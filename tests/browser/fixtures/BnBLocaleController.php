<?php

namespace Restruct\BnBrowser;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Security\Security;

/**
 * BROWSER-TEST FIXTURE ONLY - sets the logged-in member's CMS locale, so a spec can look at the
 * module in another language (bnb-browser-locale/nl_NL, then bnb-browser-locale/en_US). The CMS
 * profile form needs a sudo-mode password check first, which is not what these specs test.
 * Only en_US and nl_NL are accepted. Routed by _config/bnb-routes.yml; like every fixture it is
 * copied into the scratch host only and never loads in a real install.
 */
class BnBLocaleController extends Controller
{
    private static $url_handlers = [
        '$Locale!' => 'index',
    ];

    private static $allowed_actions = [
        'index',
    ];

    public function index(): HTTPResponse
    {
        $member = Security::getCurrentUser();
        $locale = (string) $this->getRequest()->param('Locale');
        if (!$member || !in_array($locale, ['en_US', 'nl_NL'], true)) {
            return $this->httpError(403);
        }
        $member->Locale = $locale;
        $member->write();
        return HTTPResponse::create($locale, 200)->addHeader('Content-Type', 'text/plain');
    }
}
