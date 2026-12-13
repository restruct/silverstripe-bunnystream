<?php

namespace Restruct\BunnyStream\Forms;

use Restruct\BunnyStream\Api\BunnyStreamClient;
use Restruct\BunnyStream\Model\BunnyVideo;
use SilverStripe\Control\Controller;
use SilverStripe\Forms\FormField;
use SilverStripe\Security\Permission;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\Requirements;

/**
 * CMS form field for direct-to-Bunny TUS video uploads.
 *
 * Flow:
 * 1. User picks a file
 * 2. JS calls our create_upload endpoint (creates video on Bunny, returns TUS credentials)
 * 3. Browser uploads directly to Bunny via tus-js-client (chunked, resumable)
 * 4. On completion: BunnyVideo record created/updated, ID stored in hidden input
 */
class BunnyUploadField extends FormField
{
    protected $schemaDataType = 'Custom';

    private static array $allowed_actions = [
        'createUpload',
    ];

    private static array $url_handlers = [
        'createUpload' => 'createUpload',
    ];

    /**
     * AJAX endpoint: create a video on Bunny and return TUS upload credentials.
     */
    public function createUpload()
    {
        $request = Controller::curr()->getRequest();

        # Hardening (issue #7): every call creates a video on Bunny and a BunnyVideo record, so it
        # costs storage and must not be reachable by just anyone who can reach the field's URL.
        #
        # Permission first: only CMS users may register videos. 'CMS_ACCESS' is the framework's
        # catch-all code (ADMIN or ANY CMS_ACCESS_* code, same code path on framework 5 and 6),
        # so an editor who only has access to some other CMS section is not locked out of a
        # field that sits in that section's edit form. 403: the caller is known, just not allowed.
        #
        # Since issue #6 the check is BunnyVideo::canCreate(): by default access to the VideoAdmin
        # section (CMS_ACCESS_LeftAndMain unless a project changes VideoAdmin's
        # required_permission_codes), narrower than the 'CMS_ACCESS' above on purpose, as a video
        # registered here is then managed by the same rule. A project that changes canCreate()
        # through an extension changes this endpoint with it instead of the two drifting apart.
        if (!BunnyVideo::singleton()->canCreate()) {
            return Controller::curr()->httpError(403, 'Not allowed to upload videos');
        }

        # CSRF: a logged-in editor's session cookie rides along on a cross-site request, so the
        # permission check alone does not prove the editor meant to upload. The field renders the
        # session's token in data-security-token and the JS sends it back as the SecurityID query
        # var (or X-Securityid header, which checkRequest() also accepts). This action is reached
        # directly, not through Form::httpSubmission(), so the form's own token check never runs
        # and the check has to happen here. SecurityToken::inst() is a NullSecurityToken (always
        # passes) when tokens are disabled site-wide, matching what forms do. 400, as the form
        # submission check answers a bad token.
        if (!SecurityToken::inst()->checkRequest($request)) {
            return Controller::curr()->httpError(400, 'Invalid or missing security token, reload the page and try again');
        }

        # The title is the file name the field's JS sends. A crafted request can send an array
        # (title[]=x), which BunnyStreamClient::createVideo(string) would reject as a TypeError, a
        # 500; refuse it as the bad request it is, before anything is sent to Bunny.
        $title = $request->getVar('title');
        if ($title !== null && !is_string($title)) {
            return Controller::curr()->httpError(400, 'Invalid title');
        }
        $title = $title ?: 'Untitled';

        $client = BunnyStreamClient::create();

        # Step 1: Create video object on Bunny
        $video = $client->createVideo($title);
        $videoGuid = $video->guid ?? '';

        if (!$videoGuid) {
            return Controller::curr()->httpError(500, 'Failed to create video on Bunny');
        }

        # Step 2: Get TUS upload credentials
        $tusCredentials = $client->getTusUploadCredentials($videoGuid);

        # Step 3: Create local BunnyVideo record
        $BunnyVideo = BunnyVideo::create();
        $BunnyVideo->VideoGuid = $videoGuid;
        # Issue #4: Title is Varchar(255) and the video already exists on Bunny at this point, so a
        # longer file name must not fail the write (framework 6 validates the length and throws,
        # leaving the remote video orphaned). Cut to 255 characters with mb_substr, as both the
        # validator and the column count characters, not bytes. Bunny keeps the full name.
        $BunnyVideo->Title = mb_substr($title, 0, 255);
        $BunnyVideo->Status = BunnyStreamClient::STATUS_CREATED;
        $BunnyVideo->write();

        $response = Controller::curr()->getResponse();
        $response->addHeader('Content-Type', 'application/json');
        $response->setBody(json_encode([
            'videoGuid' => $videoGuid,
            'bunnyVideoId' => $BunnyVideo->ID,
            'tusEndpoint' => $tusCredentials['endpoint'],
            'tusHeaders' => $tusCredentials['headers'],
        ]));
        return $response;
    }

    public function Field($properties = [])
    {
        $fieldId = $this->ID();
        $name = $this->getName();
        # FormField::Value() was removed in Silverstripe 6; dataValue() returns the same raw
        # value on both 5 and 6.
        $value = $this->dataValue();
        $createUrl = $this->Link('createUpload');

        # Show existing video info with poster thumbnail + a remove button to clear the relation
        $existingVideoHtml = '';
        $hasVideo = false;
        if ($value) {
            $BunnyVideo = BunnyVideo::get()->byID($value);
            if ($BunnyVideo && $BunnyVideo->exists()) {
                $hasVideo = true;
                $title = htmlspecialchars($BunnyVideo->Title);
                $status = $BunnyVideo->getStatusLabel();
                $duration = $BunnyVideo->getDurationFormatted();
                $posterUrl = $BunnyVideo->VideoGuid ? htmlspecialchars($BunnyVideo->getThumbnailUrl()) : '';
                $statusClass = $BunnyVideo->isReady() ? 'text-success' : 'text-warning';
                # Translatable copy (#3), escaped for the attribute and the text it lands in
                $removeTitle = htmlspecialchars(_t(
                    __CLASS__ . '.RemoveTitle',
                    'Detach the video - other records that point at this video keep working'
                ));
                $removeLabel = htmlspecialchars(_t(__CLASS__ . '.Remove', 'Detach'));

                # Hybrid BS4/5 classes (mr-/me-, ml-/ms-, font-weight-bold/fw-semibold) so this
                # module renders correctly on both SS5 (BS4) and SS6 (BS5) without changes.
                $posterHtml = $posterUrl
                    ? '<img src="' . $posterUrl . '" alt="" style="max-width:160px; max-height:90px; border-radius:4px; object-fit:cover;" class="me-3 mr-3" onerror="this.style.display=\'none\'">'
                    : '';

                $existingVideoHtml = <<<EXISTING
    <div id="{$fieldId}_preview" class="d-flex align-items-center p-2 border rounded" style="background:#f8f9fa;">
        {$posterHtml}
        <div class="flex-grow-1">
            <div class="fw-semibold font-weight-bold">{$title}</div>
            <small class="{$statusClass}">{$status}</small>
            <small class="text-muted ms-2 ml-2">{$duration}</small>
        </div>
        <button type="button" id="{$fieldId}_remove" class="btn btn-sm btn-outline-danger ms-2 ml-2" title="{$removeTitle}">
            <i class="font-icon-cancel"></i> {$removeLabel}
        </button>
    </div>
EXISTING;
            }
        }

        # Initial display state: if a video is attached, hide the upload UI behind the preview
        $uploadDisplay = $hasVideo ? 'none' : 'block';

        # Pull the field's own description into the upload block so it sits with the inputs
        # (and disappears together when a video is attached). Blank the FormField-level description
        # so the SS wrapping template doesn't render it a second time below.
        $descriptionText = (string) $this->getDescription();
        $descriptionHtml = $descriptionText !== '' ? '<div class="form__field-description small text-muted mt-1">' . $descriptionText . '</div>' : '';
        $this->setDescription('');

        # Behaviour scripts via the Requirements API — never inline <script> tags
        # in Field() output (those break SS admin's script ordering on initial load
        # AND don't execute on React-driven AJAX form swaps).
        # tus-js-client runs in the CMS with the editor's session, so it is a pinned, unmodified copy
        # (4.3.1) in the module's own exposed client/dist rather than a CDN URL at a floating major:
        # a new 4.x publish or a tampered CDN response can no longer change what runs here, and the
        # CMS needs no third-party origin (issue #5). Update procedure: the README next to the file.
        Requirements::javascript('restruct/silverstripe-bunnystream:client/dist/js/vendor/tus-js-client/tus.min.js');
        # Translations of the script's messages (#3): en.js plus the CMS locale's file, if there is one.
        # They need ss.i18n, which the CMS loads before any field's requirements.
        Requirements::add_i18n_javascript('restruct/silverstripe-bunnystream:client/dist/lang');
        Requirements::javascript('restruct/silverstripe-bunnystream:client/dist/js/bunny-upload-field.js');

        # Render-time config travels via data-* attributes; the static JS reads them
        # off the .bunny-upload-field wrapper and initialises each instance.
        $safeCreateUrl = htmlspecialchars($createUrl);
        $safeFieldId = htmlspecialchars($fieldId);
        # The value lands in an HTML attribute, and after a failed submit it is whatever the
        # browser posted, so it is escaped like everything else echoed here.
        $safeName = htmlspecialchars((string) $name);
        $safeValue = htmlspecialchars((string) $value);
        # CSRF token for createUpload (issue #7). SecurityToken::inst() reads the same session
        # value as the form's own SecurityID field, and it is what createUpload() checks against.
        # A NullSecurityToken (tokens disabled site-wide) returns null: the attribute is left
        # empty, the JS then sends no SecurityID, and the check passes by design.
        $safeToken = htmlspecialchars((string) SecurityToken::inst()->getValue());

        $uploadLabel = htmlspecialchars(_t(__CLASS__ . '.Upload', 'Upload video'));

        $html = <<<HTML
<div id="{$fieldId}_wrapper" class="bunny-upload-field" data-field-id="{$safeFieldId}" data-create-url="{$safeCreateUrl}" data-security-token="{$safeToken}">
    <input type="hidden" name="{$safeName}" id="{$fieldId}" value="{$safeValue}" />
    {$existingVideoHtml}

    <div id="{$fieldId}_upload" style="display:{$uploadDisplay};">
        <div class="input-group bunny-upload-controls" style="max-width:560px;">
            <input type="file" id="{$fieldId}_file" accept="video/*" class="form-control" aria-describedby="{$fieldId}_btn" style="padding:.35rem;" />
            <!-- SS CMS bundles Bootstrap 4: input-group children need the input-group-append wrapper to flush -->
            <div class="input-group-append">
                <button type="button" id="{$fieldId}_btn" class="btn btn-outline-info" disabled>{$uploadLabel}</button>
            </div>
        </div>
        <div id="{$fieldId}_status" class="text-muted small mt-1"></div>

        <div id="{$fieldId}_progress" class="progress mt-2" style="display:none; max-width:560px; height:8px;">
            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
        </div>

        <div id="{$fieldId}_result" class="mt-2 text-success small" style="display:none;"></div>
        {$descriptionHtml}
    </div>
</div>
HTML;

        return $html;
    }

    public function Type()
    {
        return 'bunny-upload';
    }
}
