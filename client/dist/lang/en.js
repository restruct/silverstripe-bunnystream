// Translations of client/dist/js/bunny-upload-field.js (restruct/silverstripe-bunnystream, #3).
// Written by hand; loaded by BunnyUploadField through Requirements::add_i18n_javascript().
if (typeof(ss) === 'undefined' || typeof(ss.i18n) === 'undefined') {
  if (typeof(console) !== 'undefined') { // eslint-disable-line no-console
    console.error('Class ss.i18n not defined');  // eslint-disable-line no-console
  }
} else {
  ss.i18n.addDictionary('en', {
      "BunnyUploadField.Preparing": "Preparing",
      "BunnyUploadField.Uploading": "Uploading",
      "BunnyUploadField.StartFailed": "the upload could not be started (HTTP {status})",
      "BunnyUploadField.NoPermission": "no permission to upload videos (HTTP 403)",
      "BunnyUploadField.TokenInvalid": "security token missing or expired, reload the page (HTTP 400)",
      "BunnyUploadField.NoEndpoint": "no upload endpoint received",
      "BunnyUploadField.UploadFailed": "Upload failed: {message}",
      "BunnyUploadField.Uploaded": "Video uploaded - save this record to confirm the link",
      "BunnyUploadField.Error": "Error: {message}"
  });
}
