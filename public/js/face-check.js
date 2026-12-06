/*
 * add/update by tanmay das 30-11-26: shared "profile picture must show one face" check.
 * Used by register/details and /profile (all roles).
 *
 * FaceCheck.attach({
 *   input:    <input type="file">,          // required
 *   preview:  <img>,                         // optional - shows the picked photo, restored on rejection
 *   status:   <div role="status">,           // optional - green / red result text
 *   libUrl:   '.../vendor/face-api/face-api.js',
 *   modelUrl: '.../vendor/face-api/model',
 *   noFaceMessage: '...',                   // optional - replaces the default "no face" text
 * });
 *
 * face-api.js (@vladmandic/face-api, TinyFaceDetector) is self-hosted and loaded only when a file is picked.
 * No face or more than one face -> alert + the file is cleared. If the library can't load the photo is allowed
 * (fail-open) so a script problem never blocks the form. Browser-only: the server does not re-check.
 */
(function () {
  'use strict';

  var MSG_NONE  = 'No face detected in this photo. Please upload a clear, front-facing photo of your face.';
  var MSG_MANY  = 'More than one face was detected. Please upload a photo with only your own face.';
  var MSG_READ  = 'This image could not be read. Please choose a JPG, PNG or WEBP photo.';
  var MSG_WAIT  = 'Please wait a moment, your profile picture is still being checked.';
  var MSG_OK    = 'Face detected. Photo looks good.';
  var MSG_CHECK = 'Checking your photo for a face...';

  var ready = null; // shared library promise

  function injectStyles() {
    if (document.getElementById('face-check-styles')) return;
    var st = document.createElement('style');
    st.id = 'face-check-styles';
    st.textContent =
      '.face-check-status{margin-top:6px;font-size:14px;font-weight:600}' +
      '.face-check-status.is-checking{color:#475569}' +
      '.face-check-status.is-ok{color:#1b7a43}' +
      '.face-check-status.is-error{color:#c62828}' +
      // add/update by tanmay das 30-11-26: own modal instead of the browser's alert()
      '.fc-modal{position:fixed;inset:0;z-index:200000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.55)}' +
      '.fc-modal[hidden]{display:none}' +
      '.fc-dialog{background:#fff;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,.3);width:100%;max-width:420px;padding:26px 24px 20px;text-align:center;font-family:inherit;animation:fcPop .18s ease-out}' +
      '@keyframes fcPop{from{transform:scale(.94);opacity:0}to{transform:none;opacity:1}}' +
      '@media (prefers-reduced-motion:reduce){.fc-dialog{animation:none}}' +
      '.fc-icon{width:58px;height:58px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;line-height:1}' +
      '.fc-icon.is-error{background:#fdecec;color:#c62828}' +
      '.fc-icon.is-wait{background:#eef2f7;color:#1C2E4A}' +
      '.fc-title{margin:0 0 8px;font-size:20px;font-weight:700;color:#1C2E4A}' +
      '.fc-text{margin:0 0 20px;font-size:15px;line-height:1.5;color:#475569}' +
      '.fc-ok{min-width:110px;border:0;border-radius:8px;padding:10px 22px;font-size:15px;font-weight:600;background:#1C2E4A;color:#fff;cursor:pointer}' +
      '.fc-ok:hover{background:#2a4166}' +
      '.fc-ok:focus-visible{outline:3px solid #00CEA8;outline-offset:2px}';
    document.head.appendChild(st);
  }

  // Accessible message modal (role=alertdialog, focus on OK, Enter/Esc/OK/backdrop close, focus returns).
  var modalEl = null, onModalClose = null, lastFocus = null;
  function showModal(type, title, text, after) {
    injectStyles();
    if (!modalEl) {
      modalEl = document.createElement('div');
      modalEl.className = 'fc-modal';
      modalEl.hidden = true;
      modalEl.innerHTML =
        '<div class="fc-dialog" role="alertdialog" aria-modal="true" aria-labelledby="fcTitle" aria-describedby="fcText">' +
          '<div class="fc-icon" aria-hidden="true"></div>' +
          '<h3 class="fc-title" id="fcTitle"></h3>' +
          '<p class="fc-text" id="fcText"></p>' +
          '<button type="button" class="fc-ok">OK</button>' +
        '</div>';
      document.body.appendChild(modalEl);
      var close = function () {
        if (modalEl.hidden) return;
        modalEl.hidden = true;
        var cb = onModalClose; onModalClose = null;
        if (cb) cb(); else if (lastFocus && lastFocus.focus) lastFocus.focus();
      };
      modalEl.querySelector('.fc-ok').addEventListener('click', close);
      modalEl.addEventListener('click', function (e) { if (e.target === modalEl) close(); });
      modalEl.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); close(); }
        if (e.key === 'Tab') { e.preventDefault(); modalEl.querySelector('.fc-ok').focus(); } // only one control
      });
    }
    var icon = modalEl.querySelector('.fc-icon');
    icon.className = 'fc-icon is-' + type;
    icon.textContent = type === 'wait' ? '⏳' : '!';
    modalEl.querySelector('.fc-title').textContent = title;
    modalEl.querySelector('.fc-text').textContent = text;
    lastFocus = document.activeElement;
    onModalClose = after || null;
    modalEl.hidden = false;
    modalEl.querySelector('.fc-ok').focus();
  }

  function loadLib(libUrl, modelUrl) {
    if (ready) return ready;
    ready = new Promise(function (resolve, reject) {
      if (window.faceapi) return resolve(window.faceapi);
      var s = document.createElement('script');
      s.src = libUrl;
      s.async = true;
      s.onload = function () { window.faceapi ? resolve(window.faceapi) : reject(new Error('faceapi missing')); };
      s.onerror = function () { reject(new Error('face-api.js failed to load')); };
      document.head.appendChild(s);
    }).then(function (faceapi) {
      return faceapi.tf.ready()
        .then(function () { return faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl); })
        .then(function () { return faceapi; });
    }).catch(function (err) { ready = null; throw err; });
    return ready;
  }

  function loadImage(url) {
    return new Promise(function (resolve, reject) {
      var img = new Image();
      img.onload = function () { resolve(img); };
      img.onerror = function () { reject(new Error('image could not be read')); };
      img.src = url;
    });
  }

  function attach(o) {
    var input = o.input, preview = o.preview, status = o.status;
    if (!input || input.dataset.faceCheck === '1') return;
    input.dataset.faceCheck = '1';
    injectStyles();

    // What the preview showed before any pick (e.g. the current avatar on /profile) - restored on rejection.
    var origSrc = preview ? preview.getAttribute('src') : null;
    var origDisplay = preview ? preview.style.display : '';
    var checking = false, seq = 0, blobUrl = null;

    function setStatus(type, text) {
      if (!status) return;
      status.hidden = !text;
      status.className = 'face-check-status' + (type ? ' is-' + type : '');
      status.textContent = text || '';
    }
    function dropBlob() { if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; } }
    function restorePreview() {
      if (!preview) return;
      if (origSrc) { preview.setAttribute('src', origSrc); preview.style.display = origDisplay; }
      else { preview.removeAttribute('src'); preview.style.display = 'none'; }
    }
    function reject(msg) {
      input.value = '';
      dropBlob();
      restorePreview();
      setStatus('error', msg);
      showModal('error', 'Photo not accepted', msg, function () { input.focus(); });
    }

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var my = ++seq;
      dropBlob();
      if (!file) { restorePreview(); checking = false; setStatus('', ''); return; }

      blobUrl = URL.createObjectURL(file);
      if (preview) { preview.src = blobUrl; preview.style.display = 'block'; }
      checking = true;
      setStatus('checking', MSG_CHECK);
      var url = blobUrl;

      loadLib(o.libUrl, o.modelUrl).then(function (faceapi) {
        return loadImage(url).then(function (img) {
          if (my !== seq) return null;
          return faceapi.detectAllFaces(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.5 }));
        });
      }).then(function (faces) {
        if (my !== seq || faces === null) return;
        if (faces.length === 0) reject(o.noFaceMessage || MSG_NONE);
        else if (faces.length > 1) reject(MSG_MANY);
        else setStatus('ok', MSG_OK);
      }).catch(function (err) {
        if (my !== seq) return;
        if (err && err.message === 'image could not be read') reject(MSG_READ);
        else { if (window.console) console.warn('Face check unavailable:', err); setStatus('', ''); }
      }).then(function () { if (my === seq) checking = false; });
    });

    // Block the form's submit while the photo is still being checked (window capture runs before
    // any page / layout submit handlers, so buttons don't switch to "Processing...").
    window.addEventListener('submit', function (e) {
      if (e.target === input.form && checking) {
        e.preventDefault();
        e.stopImmediatePropagation();
        showModal('wait', 'Checking your photo', MSG_WAIT);
      }
    }, true);
  }

  window.FaceCheck = { attach: attach };
})();
