{{--
    add/update by tanmay das 01-08-26: shared "Required Documents" checklist modal, used by
    both landlord/properties/create.blade.php and tenant/property_applications/create.blade.php
    (previously each had its own hardcoded, non-interactive copy of this modal).

    Required props:
      $requiredDocuments  - active RequiredDocument collection, already ordered, for one context
      $formId             - id of the <form> the acknowledgment should submit with

    Optional props:
      $modalId            - defaults to 'requiredDocsModal'
      $hiddenInputName    - defaults to 'acknowledged_document_ids'
      $introText           - defaults to the standard intro line
      $title              - defaults to 'Required Documents'

    The hidden input lives OUTSIDE the <form> in the DOM (this partial is included after
    the form closes, same as the old static modals were) but uses the HTML5 `form="..."`
    attribute so it still submits with it.

    This partial does NOT touch any submit button directly -- pages differ in what else
    already gates their submit button (e.g. the tenant apply page also gates on a lease
    agreement checkbox). Instead it dispatches a `requiredDocsChanged` document event and
    exposes `window.requiredDocsAllChecked(modalId)`; the including page's own script
    combines that with whatever else it already checks.

    add/update by tanmay das 01-08-26: modal can no longer be skipped -- no "x" button, no
    backdrop-click/Escape dismissal. The only way out is the "Accept" footer button, which
    stays disabled until every item is checked (mirrors the submit-button gating above, but
    also blocks just closing the popup and ignoring it).

    add/update by tanmay das 03-08-26: pass $dismissible = true to add a close ("x") button plus
    backdrop-click/Escape dismissal -- for callers where closing without accepting is safe (it
    just leaves the underlying page as-is, e.g. the background-check gate) rather than silently
    unlocking a form's submit button. Defaults to false so property-create/tenant-apply keep the
    original non-dismissible behavior.

    add/update by tanmay das 03-08-26: pass $googleStyle = true for the Material/Google-consent-
    dialog look (rounded card, scrollable bordered text box, Google-blue pill Accept button, text
    "Cancel" button next to it). Purely visual -- the accept/validation logic is unchanged.

    add/update by tanmay das 29-08-26: pass $closeUrl to add a close ("x") button that LEAVES the
    page instead of dismissing the dialog -- for the non-dismissible callers (property create /
    property apply), where the whole point is that the form behind it must not be used without
    accepting. It is a plain link, so backdrop-click and Escape stay disabled: the only ways out
    are Accept or going where $closeUrl points. Ignored when $dismissible is true (that already
    renders a real dismiss button).

    add/update by tanmay das 15-08-26: $googleStyle now defaults to TRUE -- the landlord
    property-create and tenant property-apply modals were the last two callers still on the plain
    Bootstrap 4 look and now match the KYC / background-check / income-verification ones. The
    styling was also reworked to sit closer to a Google license-consent dialog (Material surface,
    22px title, bordered scroll region with list dividers, right-aligned text + pill actions) with
    a hard 15px minimum on every piece of text in the dialog. Pass $googleStyle = false to opt a
    caller back out to the plain Bootstrap look.
--}}
@php
  $modalId = $modalId ?? 'requiredDocsModal';
  $hiddenInputName = $hiddenInputName ?? 'acknowledged_document_ids';
  $introText = $introText ?? 'Please have the following documents ready before you begin registration.';
  $title = $title ?? 'Required Documents';
  $dismissible = $dismissible ?? false;
  $closeUrl = $closeUrl ?? null;
  $googleStyle = $googleStyle ?? true;
@endphp

@if($googleStyle)
<style>
  /* --- surface ------------------------------------------------------------ */
  #{{ $modalId }} .modal-dialog{ max-width: 560px; }
  #{{ $modalId }} .modal-content{
    border: none;
    border-radius: 28px;
    box-shadow: 0 24px 38px 3px rgba(0,0,0,.14), 0 9px 46px 8px rgba(0,0,0,.12), 0 11px 15px -7px rgba(0,0,0,.2);
    font-family: "Google Sans", Roboto, Arial, sans-serif;
    font-size: 15px;            /* 15px floor for everything inside the dialog */
    color: #202124;
    overflow: hidden;
  }
  #{{ $modalId }} .modal-content *{ font-size: inherit; }

  /* --- header ------------------------------------------------------------- */
  #{{ $modalId }} .modal-header{
    border-bottom: none; padding: 28px 28px 12px; align-items: flex-start;
  }
  #{{ $modalId }} .modal-title{
    font-size: 22px !important; font-weight: 400; line-height: 1.35; color: #202124;
    display: flex; align-items: flex-start;
  }
  #{{ $modalId }} .modal-title i{
    color: #1a73e8; font-size: 22px !important; line-height: 1.35; flex: 0 0 auto;
  }
  #{{ $modalId }} .close{
    font-size: 26px !important; font-weight: 300; color: #5f6368; opacity: 1; text-shadow: none;
    line-height: 1; padding: 4px 8px; margin: -4px -8px 0 0; border-radius: 50%;
  }
  #{{ $modalId }} .close:hover{ color: #202124; background: rgba(60,64,67,.08); }
  #{{ $modalId }} .close:focus{ outline: none; box-shadow: 0 0 0 2px rgba(26,115,232,.4); }

  /* --- body --------------------------------------------------------------- */
  #{{ $modalId }} .modal-body{ padding: 0 28px 4px; color: #3c4043; line-height: 1.55; }
  #{{ $modalId }} .modal-body .text-muted{ color: #5f6368 !important; }
  #{{ $modalId }} .modal-body .small{ font-size: 15px !important; }

  /* Scrollable licence-text region, the way Google's consent dialogs frame theirs. */
  #{{ $modalId }} .gstyle-scrollbox{
    border: 1px solid #dadce0;
    border-radius: 12px;
    max-height: 46vh;
    overflow-y: auto;
    padding: 4px 16px;
    background: #fff;
    overscroll-behavior: contain;
  }
  #{{ $modalId }} .gstyle-scrollbox::-webkit-scrollbar{ width: 10px; }
  #{{ $modalId }} .gstyle-scrollbox::-webkit-scrollbar-thumb{
    background: #dadce0; border-radius: 10px; border: 3px solid #fff;
  }
  #{{ $modalId }} .gstyle-scrollbox::-webkit-scrollbar-thumb:hover{ background: #bdc1c6; }

  /* --- checklist rows ----------------------------------------------------- */
  #{{ $modalId }} .gstyle-scrollbox .custom-control{
    padding: 14px 0 14px 34px; margin: 0 !important;
    border-bottom: 1px solid #f1f3f4;
  }
  #{{ $modalId }} .gstyle-scrollbox .custom-control:last-child{ border-bottom: none; }
  #{{ $modalId }} .custom-control-label{ color: #202124; font-weight: 500; cursor: pointer; }
  #{{ $modalId }} .custom-control-label .text-muted{ font-weight: 400; margin-top: 2px; }
  #{{ $modalId }} .custom-control-label::before,
  #{{ $modalId }} .custom-control-label::after{
    width: 18px; height: 18px; left: -34px; top: 2px;
  }
  #{{ $modalId }} .custom-control-label::before{
    background-color: #fff; border: 2px solid #5f6368; border-radius: 3px;
  }
  #{{ $modalId }} .custom-control-input:checked ~ .custom-control-label::before{
    background-color: #1a73e8; border-color: #1a73e8;
  }
  #{{ $modalId }} .custom-control-input:focus ~ .custom-control-label::before{
    box-shadow: 0 0 0 4px rgba(26,115,232,.25);
  }

  /* --- footer ------------------------------------------------------------- */
  #{{ $modalId }} .modal-footer{
    border-top: 1px solid #e8eaed; padding: 16px 28px 20px; margin-top: 12px;
  }
  #{{ $modalId }} .modal-footer .btn{ font-size: 15px !important; }
  /* add/update by tanmay das 27-10-26: Accept in the theme navy, Cancel #d6d6d4 (site-wide button colours) */
  #{{ $modalId }} .btn-gstyle-primary{
    background: #1C2E4A; border-color: #1C2E4A; color: #fff !important; border-radius: 24px;
    padding: .55rem 1.65rem; font-weight: 500; letter-spacing: .01em; box-shadow: none;
  }
  #{{ $modalId }} .btn-gstyle-primary:hover:not(:disabled),
  #{{ $modalId }} .btn-gstyle-primary:focus:not(:disabled){ background: #2A4368; border-color: #2A4368; }
  #{{ $modalId }} .btn-gstyle-primary:focus{ box-shadow: 0 0 0 4px rgba(0,206,168,.35); }
  #{{ $modalId }} .btn-gstyle-primary:disabled{
    background: #e8eaed; border-color: #e8eaed; color: #9aa0a6 !important;
    opacity: 1; cursor: not-allowed;
  }
  #{{ $modalId }} .btn-gstyle-text{
    background: #d6d6d4; border: none; color: #1C2E4A; font-weight: 500;
    padding: .55rem 1.15rem; border-radius: 24px;
  }
  #{{ $modalId }} .btn-gstyle-text:hover{ background: #c6c6c3; color: #1C2E4A; }
  #{{ $modalId }} .btn-gstyle-text:focus{ box-shadow: 0 0 0 4px rgba(0,206,168,.35); }

  /* --- small screens ------------------------------------------------------ */
  @media (max-width: 575.98px){
    #{{ $modalId }} .modal-content{ border-radius: 20px; }
    #{{ $modalId }} .modal-header{ padding: 20px 18px 10px; }
    #{{ $modalId }} .modal-title{ font-size: 20px !important; }
    #{{ $modalId }} .modal-body{ padding: 0 18px 4px; }
    #{{ $modalId }} .gstyle-scrollbox{ max-height: 42vh; padding: 2px 12px; }
    #{{ $modalId }} .modal-footer{ padding: 14px 18px 16px; }
  }
</style>
@endif

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}Label" aria-hidden="true"
     @if(!$dismissible) data-backdrop="static" data-keyboard="false" @endif>
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="{{ $modalId }}Label">
          <i class="fas fa-info-circle mr-2 text-primary"></i>{{ $title }}
        </h5>
        @if($dismissible)
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
        @elseif($closeUrl)
        {{-- add/update by tanmay das 29-08-26: a link, not a data-dismiss button -- dismissing
             would leave the gated form usable behind an unaccepted checklist. --}}
        <a href="{{ $closeUrl }}" class="close" style="text-decoration:none;" aria-label="{{ $closeLabel ?? 'Close and leave this page' }}"
           title="{{ $closeLabel ?? 'Close and leave this page' }}">
          <span aria-hidden="true">&times;</span>
        </a>
        @endif
      </div>
      <div class="modal-body">
        <p class="mb-3">{{ $introText }}</p>

        @if($requiredDocuments->isEmpty())
          <p class="text-muted mb-0">No checklist items configured.</p>
        @else
          <div @if($googleStyle) class="gstyle-scrollbox" @endif>
            @foreach($requiredDocuments as $i => $doc)
              <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox" class="custom-control-input js-required-doc-check"
                       id="{{ $modalId }}_item_{{ $doc->id }}"
                       data-modal-id="{{ $modalId }}"
                       data-doc-id="{{ $doc->id }}">
                <label class="custom-control-label" for="{{ $modalId }}_item_{{ $doc->id }}">
                  {{ chr(65 + ($i % 26)) }}. {{ $doc->label }}
                  @if($doc->description)
                    <div class="text-muted small">{{ $doc->description }}</div>
                  @endif
                </label>
              </div>
            @endforeach
          </div>
          <div class="small text-muted mt-2">
            Check off each item once you have it ready — all must be checked before you can accept.
          </div>
        @endif
      </div>
      <div class="modal-footer">
        @if($googleStyle && $dismissible)
        <button type="button" class="btn btn-gstyle-text" data-dismiss="modal">Cancel</button>
        @endif
        <button type="button" class="btn {{ $googleStyle ? 'btn-gstyle-primary' : 'btn-primary' }}" id="{{ $modalId }}AcceptBtn" data-dismiss="modal" disabled>
          <i class="fas fa-check mr-1"></i> Accept
        </button>
      </div>
    </div>
  </div>
</div>

<input type="hidden" name="{{ $hiddenInputName }}" id="{{ $modalId }}HiddenInput" form="{{ $formId }}" value="[]">

<script>
(function () {
  var modalId = '{{ $modalId }}';
  var hiddenInput = document.getElementById(modalId + 'HiddenInput');
  var acceptBtn = document.getElementById(modalId + 'AcceptBtn');
  var checkboxes = Array.prototype.slice.call(
    document.querySelectorAll('.js-required-doc-check[data-modal-id="' + modalId + '"]')
  );

  function computeCheckedIds() {
    return checkboxes.filter(function (cb) { return cb.checked; })
                      .map(function (cb) { return cb.getAttribute('data-doc-id'); });
  }

  function updateState() {
    var checkedIds = computeCheckedIds();
    var allChecked = checkedIds.length === checkboxes.length;
    hiddenInput.value = JSON.stringify(checkedIds);

    if (acceptBtn) {
      acceptBtn.disabled = !allChecked;
    }

    document.dispatchEvent(new CustomEvent('requiredDocsChanged', {
      detail: { modalId: modalId, allChecked: allChecked }
    }));
  }

  window.requiredDocsAllChecked = window.requiredDocsAllChecked || function (id) {
    // No items configured for this modal -- nothing to block on.
    var boxes = document.querySelectorAll('.js-required-doc-check[data-modal-id="' + id + '"]');
    if (boxes.length === 0) return true;
    return Array.prototype.every.call(boxes, function (cb) { return cb.checked; });
  };

  checkboxes.forEach(function (cb) {
    cb.addEventListener('change', updateState);
  });

  updateState();
})();
</script>
