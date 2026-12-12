{{-- add/update by tanmay das 19-10-26: the applicant-card styles, moved out of landlord/applications/applicants so the
     admin's read-only applicants page (admin/applications/applicants) renders the same cards. Include it inside a
     @push('styles'); markup classes: .applicant-card, .screen-tile, .agr-steps, .credit-band-*, ... --}}
<style>
  /* add/update by tanmay das 29-09-26: applicants shown as cards instead of table rows.
     Own class names on purpose -- custom-style.css turns .d-flex.align-items-center,
     .card-header.d-flex and .list-group-item into centred columns on phones. */
  /* add/update by tanmay das 06-10-26: compact card redesign */
  .applicant-card { border: 1px solid #e3e7ed; border-radius: .75rem; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); overflow: hidden; transition: box-shadow .15s; }
  .applicant-card:hover { box-shadow: 0 4px 14px rgba(16, 24, 40, .08); }
  .applicant-card .applicant-head {
    display: flex; flex-direction: row; align-items: center; gap: .75rem;
    padding: .85rem 1rem; border-bottom: 1px solid #eef1f4; background: #f8f9fb;
  }
  .applicant-card .tenant-avatar { width: 52px; height: 52px; object-fit: cover; background: #e9ecef; flex-shrink: 0; }
  .applicant-card .min-w-0 { min-width: 0; }
  .applicant-card .applicant-name { font-weight: 700; font-size: 1rem; line-height: 1.2; word-break: break-word; }
  .applicant-card .applicant-badges { line-height: 1; }
  .applicant-card .applicant-badges .badge { font-size: 14px; margin: .25rem .15rem 0 0; }
  .applicant-card .kyc-tick {
    display: inline-flex; align-items: center; justify-content: center; vertical-align: middle;
    width: 1.1rem; height: 1.1rem; margin: .25rem .15rem 0 0; border-radius: 50%;
    background: #1b8a4c; color: #fff; font-size: 10px; cursor: help;
  }
  .applicant-card .kyc-tick:focus { outline: 2px solid #1b6b3d; outline-offset: 2px; }
  /* add/update by tanmay das 14-10-26: status badge on its own line under the application number */
  .applicant-card .applicant-appno { display: flex; flex-direction: column; align-items: flex-start; gap: .3rem; margin-top: .3rem; font-size: 14px; }
  .applicant-card .applicant-appno .badge { font-size: 14px; white-space: normal; text-align: left; line-height: 1.3; } /* 14-10-26: long status text wraps */
  .applicant-card .applicant-slno { align-self: flex-start; font-size: 14px; }
  .applicant-card .applicant-body { padding: .75rem 1rem .5rem; }
  .applicant-card .applicant-section-title { font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #1C2E4A; margin: 0 0 .45rem; }
  .applicant-card .screen-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-bottom: .85rem; }
  /* add/update by tanmay das 11-12-26: first screening row = Background Check | Income Verification | Criminal Record Check */
  .applicant-card .screen-grid.screen-grid-3 { grid-template-columns: repeat(3, 1fr); margin-bottom: .5rem; }
  @media (max-width: 575.98px) { .applicant-card .screen-grid.screen-grid-3 { grid-template-columns: 1fr 1fr; } }
  .applicant-card .screen-tile { border: 1px solid #eef1f4; border-radius: .5rem; padding: .45rem .55rem; background: #fcfdfe; min-width: 0; }
  .applicant-card .screen-tile-label { font-size: 14px; color: #475569; margin-bottom: .25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .applicant-card .screen-tile-value { display: flex; flex-direction: row; flex-wrap: wrap; align-items: center; gap: .3rem; min-height: 1.6rem; font-size: 14px; color: #1C2E4A; }
  .applicant-card .screen-tile-value .badge { font-size: 14px; }
  .applicant-card .screen-tile-value form { margin: 0; }
  /* agreement progress tracker */
  .applicant-card .agr-steps { list-style: none; padding: 0; margin: 0 0 .4rem; display: grid; grid-template-columns: repeat(4, 1fr); position: relative; }
  .applicant-card .agr-steps::before { content: ""; position: absolute; top: .8rem; left: 12.5%; right: 12.5%; height: 2px; background: #e3e7ed; }
  .applicant-card .agr-step { position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; min-width: 0; }
  .applicant-card .agr-step-dot {
    position: relative; z-index: 1; width: 1.6rem; height: 1.6rem; border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-size: 12px; background: #fff; border: 2px solid #94a3b8; color: #64748b;
  }
  .applicant-card .agr-step.is-done .agr-step-dot { background: #1b8a4c; border-color: #1b8a4c; color: #fff; }
  .applicant-card .agr-step.is-wait .agr-step-dot { background: #fff8e6; border-color: #e0a800; color: #9a6700; }
  .applicant-card .agr-step.is-error .agr-step-dot { background: #dc3545; border-color: #dc3545; color: #fff; }
  .applicant-card .agr-step.is-action .agr-step-dot { background: #e8f1fb; border-color: #1c79c7; color: #1c79c7; }
  .applicant-card .agr-step-label { font-size: 14px; font-weight: 700; color: #1C2E4A; margin-top: .25rem; }
  .applicant-card .agr-step-sub { font-size: 14px; color: #475569; line-height: 1.35; margin-top: .1rem; }
  .applicant-card .agr-step-link { font-size: 14px; font-weight: 600; color: #00695a; text-decoration: none; vertical-align: baseline; }
  .applicant-card .agr-step-link:hover, .applicant-card .agr-step-link:focus { color: #004d42; text-decoration: underline; }
  .applicant-card .agr-generate { padding: .1rem .55rem; font-size: 14px; font-weight: 600; line-height: 1.4; border-radius: .35rem; background: #00695a; border-color: #00695a; color: #fff; }
  .applicant-card .agr-generate:hover, .applicant-card .agr-generate:focus { background: #004d42; border-color: #004d42; color: #fff; }
  .applicant-card .agr-meta { display: flex; flex-direction: row; flex-wrap: wrap; gap: .25rem .9rem; font-size: 14px; color: #1C2E4A; margin-bottom: .6rem; }
  .applicant-card .agr-meta i { color: #475569; width: 1rem; }
  .applicant-card .applicant-applied { display: flex; flex-direction: row; justify-content: space-between; gap: .5rem; font-size: 14px; color: #1C2E4A; padding-top: .5rem; border-top: 1px dashed #eef1f4; }
  .applicant-card .applicant-applied-label { color: #475569; }
  .applicant-card .card-footer { background: #fff; border-top: 1px solid #eef1f4; padding: .65rem 1rem; }
  .applicant-card .applicant-actions { display: flex; flex-direction: row; gap: .5rem; align-items: stretch; }
  .applicant-card .applicant-actions > * { flex: 1 1 0; min-width: 0; }
  .applicant-card .applicant-profile-btn { display: flex; align-items: center; justify-content: center; font-size: 14px; }
  /* add/update by tanmay das 14-10-26: Finalize and Profile the same height (Finalize was 35px, Profile 42px
     from the theme's .btn padding) -- also covers the disabled Finalize inside its tooltip <span> */
  .applicant-card .applicant-actions .finalize-radio,
  .applicant-card .applicant-actions .applicant-profile-btn { min-height: 42px; }
  /* add/update by tanmay das 06-10-26: everything on the card at 14px, badge colours readable (WCAG AA) */
  .applicant-card .badge { font-size: 14px; font-weight: 600; padding: .25em .6em; border: 1px solid transparent; }
  .applicant-card .badge-success   { background: #e3f6ec; color: #14532d; border-color: #b7e2c8; }
  .applicant-card .badge-warning   { background: #fff4d6; color: #6b4a00; border-color: #f3d27a; }
  .applicant-card .badge-danger    { background: #fde4e6; color: #8f1d27; border-color: #f5b9be; }
  .applicant-card .badge-info      { background: #e3f0fb; color: #0b4a7a; border-color: #b9d6f0; }
  .applicant-card .badge-light     { background: #eef1f5; color: #334155; border-color: #d5dbe3; }
  .applicant-card .badge-secondary { background: #e9ecef; color: #334155; border-color: #cfd4da; }
  .applicant-card .badge-dark      { background: #1C2E4A; color: #fff; }
  .applicant-card .application-no  { color: #00695a; }
  .applicant-card .text-muted      { color: #475569 !important; }
  /* theme .btn-primary / .btn-info are light teal with white text (2-3:1) -- darker fills on the card's own buttons */
  .applicant-card .btn.agr-generate { background: #00695a !important; border-color: #00695a !important; color: #fff !important; }
  .applicant-card .btn.agr-generate:hover, .applicant-card .btn.agr-generate:focus { background: #004d42 !important; border-color: #004d42 !important; }
  .applicant-card .btn.applicant-profile-btn { background: #1C2E4A !important; border-color: #1C2E4A !important; color: #fff !important; }
  .applicant-card .btn.applicant-profile-btn:hover, .applicant-card .btn.applicant-profile-btn:focus { background: #2A4368 !important; border-color: #2A4368 !important; }
  /* add/update by tanmay das 01-10-26: saved contact-consent read-only modal */
  .consent-list { padding-left: 1.25rem; }
  .consent-list li { padding: .5rem 0; border-bottom: 1px dashed #eef1f4; }
  .consent-list li:last-child { border-bottom: 0; }
  .consent-list .consent-desc { color: #495057; font-size: .9rem; margin-top: .2rem; white-space: pre-line; }
  /* add/update by tanmay das 29-09-26 / 06-10-26: tenant contact (after "Request for Contact info") on one compact line */
  .applicant-card .applicant-contact { display: flex; flex-direction: row; flex-wrap: wrap; gap: .2rem .9rem; margin-top: .55rem; padding: .4rem .6rem; border: 1px solid #cdeee4; background: #f2fbf8; border-radius: .5rem; font-size: 14px; }
  .applicant-card .applicant-contact-row { display: inline-flex; flex-direction: row; align-items: center; gap: .35rem; min-width: 0; }
  .applicant-card .applicant-contact-row i { color: #1b6b3d; flex-shrink: 0; }
  .applicant-card .applicant-contact-row a { font-weight: 600; color: #00695a; word-break: break-all; }
  /* add/update by tanmay das 28-09-26: credit-band pills -- tint + border from the gauge colour,
     text darkened so every band (incl. yellow "Good") passes WCAG AA on its tint */
  .credit-band-badge { font-size: 14px; border: 1px solid transparent; }
  .credit-band-poor      { background: rgba(217, 83, 79, .12);  border-color: rgba(217, 83, 79, .35);  color: #a32b27; }
  .credit-band-fair      { background: rgba(240, 136, 62, .14); border-color: rgba(240, 136, 62, .40); color: #9a4a0e; }
  .credit-band-good      { background: rgba(245, 195, 66, .20); border-color: rgba(245, 195, 66, .60); color: #7a5800; }
  .credit-band-very-good { background: rgba(139, 195, 74, .16); border-color: rgba(139, 195, 74, .45); color: #3f6b12; }
  .credit-band-excellent { background: rgba(46, 158, 91, .13);  border-color: rgba(46, 158, 91, .35);  color: #1b6b3d; }
  /* add/update by tanmay das 06-10-26: agreement source choice in the Finalize modal */
  .agreement-choice .agreement-option {
    display: flex; flex-direction: row; align-items: center; justify-content: space-between; gap: .75rem;
    padding: .5rem .75rem; border: 1px solid #e3e7ed; border-radius: .5rem; margin-bottom: .5rem;
  }
  .agreement-choice .agreement-option .btn { flex-shrink: 0; }
  .agreement-choice .agreement-option-missing { background: #fff7f7; border-color: #f1c4c4; } /* 14-10-26 */
  /* add/update by tanmay das 14-10-26: compact badge-style "view" links in the Finalize modal's email note */
  .finalize-doc-links { display: flex; flex-wrap: wrap; gap: .4rem; }
  /* two classes so it beats AdminLTE's `.alert a { color:#fff; text-decoration:underline }` */
  .finalize-doc-links .finalize-doc-link {
    display: inline-flex; align-items: center; padding: .2rem .65rem; border-radius: 999px;
    background: #fff; border: 1px solid #9fd3cb; color: #00695a; font-size: 13px; font-weight: 600; line-height: 1.4;
    text-decoration: none;
  }
  .finalize-doc-links .finalize-doc-link:hover, .finalize-doc-links .finalize-doc-link:focus { background: #00695a; border-color: #00695a; color: #fff; text-decoration: none; }
  /* the group heading is a <legend>, so give it the theme's label look (custom-style.css `label`) */
  .agreement-choice > legend { font-size: 1rem; font-weight: 700; color: var(--brand-navy); margin-bottom: .35rem; }
  .agreement-choice .agreement-option-file { font-size: .85rem; color: #495057; word-break: break-all; }
  /* add/update by tanmay das 06-10-26: "Sent to Tenant" record modal */
  .sent-record { border: 1px solid #e3e7ed; border-radius: .5rem; overflow: hidden; }
  .sent-record-head { display: flex; flex-direction: row; align-items: center; gap: .5rem; padding: .5rem .75rem; background: #f8f9fb; border-bottom: 1px solid #eef1f4; }
  .sent-record-table th { width: 45%; font-weight: 600; font-size: .85rem; color: #495057; padding-left: .75rem; }
  .sent-record-table td { font-size: .9rem; word-break: break-word; }
  .sent-record-table tr:first-child th, .sent-record-table tr:first-child td { border-top: 0; }
  /* add/update by tanmay das 06-10-26: "Finalize Tenant" radio -- one finalized tenant per property */
  .applicant-card.is-finalized { border-color: #1b8a4c; box-shadow: 0 0 0 2px rgba(27, 138, 76, .25); }
  .finalize-radio {
    display: flex; flex-direction: row; align-items: center; justify-content: center; gap: .5rem; width: 100%;
    padding: .3rem .6rem; border: 2px solid #ced4da; border-radius: .4rem; background: #fff;
    color: #1C2E4A; font-weight: 600; font-size: 14px; line-height: 1.5; cursor: pointer; height: 100%;
  }
  .finalize-radio:hover:not(:disabled):not(.is-checked) { border-color: #1b8a4c; color: #1b6b3d; }
  .finalize-radio:focus-visible { outline: 2px solid #1b6b3d; outline-offset: 2px; }
  .finalize-radio:disabled { opacity: .55; cursor: not-allowed; }
  .finalize-radio .finalize-dot {
    position: relative; width: 1rem; height: 1rem; flex-shrink: 0;
    border: 2px solid currentColor; border-radius: 50%;
  }
  .finalize-radio.is-checked { border-color: #1b8a4c; background: #eaf7ef; color: #1b6b3d; cursor: default; }
  .finalize-radio.is-checked .finalize-dot::after {
    content: ""; position: absolute; top: 2px; right: 2px; bottom: 2px; left: 2px; border-radius: 50%; background: currentColor;
  }
</style>
