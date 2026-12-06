(function () {
  const debounce = (fn, ms=200) => { let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; };
  const postalOk = (v)=> /^[ABCEGHJ-NPRSTVXY]\d[ABCEGHJ-NPRSTV-Z]\s?\d[ABCEGHJ-NPRSTV-Z]\d$/i.test((v||'').trim());
  const attachSubmitLock = (form) => {
    if (!form) return;
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"], .js-primary-submit');
      if (btn) {
        btn.disabled = true;
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Saving...`;
      }
    });
  };
  document.querySelectorAll('form.js-lock-on-submit').forEach(attachSubmitLock);

  window.TenantStep1Guard = function ({formSel, submitSel}) {
    const form=document.querySelector(formSel), submit=document.querySelector(submitSel);
    if(!form||!submit) return;
    const f = n => form.querySelector(`[name="${n}"]`);
    const ok = () => {
      const v = n => (f(n)?.value||'').trim();
      const filled = ['living_house_no','living_street','living_from','current_landlord_name','current_landlord_house_no','current_landlord_street'].every(n=>v(n).length>0);
      const selectsOk = ['living_country_id','living_province_id','living_city_id','current_landlord_country_id','current_landlord_province_id','current_landlord_city_id'].every(n=>!!v(n));
      const postalsOk = postalOk(v('living_postal_code')) && postalOk(v('current_landlord_postal_code'));
      return filled && selectsOk && postalsOk;
    };
    const update=()=>{ submit.disabled = !ok(); };
    update();
    form.addEventListener('input', debounce(update,100));
    form.addEventListener('change', debounce(update,0));
    attachSubmitLock(form);
  };

  window.TenantStep2Guard = function ({formSel, tableSel, nextSel}) {
    const table = document.querySelector(tableSel), next=document.querySelector(nextSel);
    const countRefs = ()=> (table ? table.querySelectorAll('.js-ref-row').length : 0);
    const update = ()=> { if (next) next.disabled = (countRefs()<1); };
    update();
    const obs = new MutationObserver(update);
    if (table) obs.observe(table, {childList:true, subtree:true});
    const form=document.querySelector(formSel);
    if (form) attachSubmitLock(form);
  };

  window.TenantStep3Guard = function ({formSel, submitSel}) {
    const form=document.querySelector(formSel), submit=document.querySelector(submitSel);
    if(!form||!submit) return;
    attachSubmitLock(form);
    const have = key => form.dataset[key]==='1';
    const reqs = [
      {name:'pay_slip_1', required:()=>!have('havePaySlip1')},
      {name:'pay_slip_2', required:()=>!have('havePaySlip2')},
      {name:'pay_slip_3', required:()=>!have('havePaySlip3')},
      // credit_report moved to step 4 -- add/update by tanmay das 25-09-26
      {name:'bank_statement_1', required:()=>!have('haveBank1')},
      {name:'bank_statement_2', required:()=>!have('haveBank2')},
      {name:'bank_statement_3', required:()=>!have('haveBank3')},
    ];
    const fileOk = input => {
      if (!input) return false;
      if (!input.required && !input.files.length) return true;
      if (!input.files.length) return false;
      const f = input.files[0];
      const okType = /(pdf|jpe?g|png|webp)$/i.test((f.name.split('.').pop()||'')); 
      const okSize = f.size <= 5*1024*1024;
      return okType && okSize;
    };
    const allOk = ()=> {
      for (const r of reqs) {
        const inp = form.querySelector(`[name="${r.name}"]`);
        if (r.required()) { if (!fileOk(inp)) return false; }
        else if (inp && inp.files.length && !fileOk(inp)) { return false; }
      }
      return true;
    };
    const update=()=>{ submit.disabled = !allOk(); };
    update();
    form.addEventListener('input', debounce(update,100));
    form.addEventListener('change', debounce(update,0));
  };
})();
