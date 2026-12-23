{{-- add/update by tanmay das 22-12-26: the user's browser time zone, posted with every rent reporting form and stored
     in the audit trail (read with TimezoneService::postedTimezone, same pattern as agreement_tz) --}}
<input type="hidden" name="{{ \App\Models\RentReportingEvent::TZ_FIELD }}" value="">
<script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
