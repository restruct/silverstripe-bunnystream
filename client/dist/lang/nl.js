// Translations of client/dist/js/bunny-upload-field.js (restruct/silverstripe-bunnystream, #3).
// Written by hand; loaded by BunnyUploadField through Requirements::add_i18n_javascript().
if (typeof(ss) === 'undefined' || typeof(ss.i18n) === 'undefined') {
  if (typeof(console) !== 'undefined') { // eslint-disable-line no-console
    console.error('Class ss.i18n not defined');  // eslint-disable-line no-console
  }
} else {
  ss.i18n.addDictionary('nl', {
      "BunnyUploadField.Preparing": "Voorbereiden",
      "BunnyUploadField.Uploading": "Uploaden",
      "BunnyUploadField.StartFailed": "upload kon niet worden gestart (HTTP {status})",
      "BunnyUploadField.NoPermission": "geen rechten om video's te uploaden (HTTP 403)",
      "BunnyUploadField.TokenInvalid": "beveiligingstoken ontbreekt of is verlopen, herlaad de pagina (HTTP 400)",
      "BunnyUploadField.NoEndpoint": "geen upload endpoint ontvangen",
      "BunnyUploadField.UploadFailed": "Upload mislukt: {message}",
      "BunnyUploadField.Uploaded": "Video geüpload - sla dit record op om de koppeling te bevestigen",
      "BunnyUploadField.Error": "Fout: {message}"
  });
}
