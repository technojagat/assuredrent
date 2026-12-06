{{-- add/update by tanmay das 06-10-26: view a document on the page without downloading it.
     Any link/button with data-doc-preview="<inline url>" opens this modal. Optional attributes:
       data-doc-title     heading shown in the modal
       data-doc-download  download url (shows a Download button)
       data-doc-ext       file extension (pdf / jpg / png / doc ...) when the url doesn't end in one
     PDFs show in an embedded viewer, images directly; anything else (Word) can't be shown by a browser,
     so the modal offers Download / Open instead. The link's own href stays as the no-JS fallback. --}}
@once
<div class="modal fade" id="docPreviewModal" tabindex="-1" role="dialog" aria-labelledby="docPreviewTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-truncate" id="docPreviewTitle"><i class="fas fa-file-alt mr-2" aria-hidden="true"></i><span>Document</span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body p-0 doc-preview-body">
        <iframe class="doc-preview-frame" title="Document preview" hidden></iframe>
        <img class="doc-preview-img" alt="" hidden>
        <div class="doc-preview-none text-center p-5" hidden>
          <i class="fas fa-file-word fa-3x text-muted mb-3" aria-hidden="true"></i>
          <p class="mb-0">This file type can&rsquo;t be shown in the browser. Please download it to view.</p>
        </div>
      </div>
      <div class="modal-footer">
        <a href="#" class="btn btn-outline-secondary doc-preview-open" target="_blank" rel="noopener">
          <i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i> Open in new tab
        </a>
        <a href="#" class="btn btn-primary doc-preview-download">
          <i class="fas fa-download mr-1" aria-hidden="true"></i> Download
        </a>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@push('styles')
<style>
  .doc-preview-body { background: #525659; min-height: 60vh; display: flex; align-items: center; justify-content: center; }
  .doc-preview-frame { width: 100%; height: 75vh; border: 0; display: block; background: #fff; }
  .doc-preview-img { max-width: 100%; max-height: 75vh; display: block; margin: 0 auto; background: #fff; }
  .doc-preview-none { background: #fff; width: 100%; }
  @media (max-width: 575.98px) { .doc-preview-frame { height: 70vh; } }
</style>
@endpush

@push('scripts')
<script>
  (function () {
    var modal = document.getElementById('docPreviewModal');
    if (!modal) return;
    var frame = modal.querySelector('.doc-preview-frame');
    var img = modal.querySelector('.doc-preview-img');
    var none = modal.querySelector('.doc-preview-none');
    var openBtn = modal.querySelector('.doc-preview-open');
    var dlBtn = modal.querySelector('.doc-preview-download');
    var titleEl = modal.querySelector('#docPreviewTitle span');

    function extOf(trigger, url) {
      var ext = (trigger.getAttribute('data-doc-ext') || '').toLowerCase();
      if (ext) return ext;
      var path = url.split('?')[0].split('#')[0];
      var m = path.match(/\.([a-z0-9]+)$/i);
      return m ? m[1].toLowerCase() : 'pdf'; // inline routes without an extension serve PDFs
    }

    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('[data-doc-preview]');
      if (!trigger || e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return; // let new-tab clicks through
      e.preventDefault();
      var url = trigger.getAttribute('data-doc-preview');
      var ext = extOf(trigger, url);
      var title = trigger.getAttribute('data-doc-title') || 'Document';
      var download = trigger.getAttribute('data-doc-download');

      titleEl.textContent = title;
      img.alt = title;
      frame.hidden = img.hidden = none.hidden = true;
      frame.removeAttribute('src'); img.removeAttribute('src');
      if (ext === 'pdf') { frame.src = url; frame.hidden = false; }
      else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].indexOf(ext) !== -1) { img.src = url; img.hidden = false; }
      else { none.hidden = false; }

      openBtn.href = url;
      dlBtn.hidden = !download;
      if (download) dlBtn.href = download;
      $(modal).modal('show');
    });

    // stop loading the document once the modal is closed
    $(modal).on('hidden.bs.modal', function () { frame.removeAttribute('src'); img.removeAttribute('src'); });
  })();
</script>
@endpush
@endonce
