// Global helpers for FasiChat pages — non-intrusive and defensive
(function(){
  if(window.FasiChat) return; // don't override
  window.FasiChat = {};

  window.FasiChat.sanitize = function(str){return String(str).replace(/</g,'&lt;').replace(/>/g,'&gt;');};

  window.FasiChat.toggleSidebar = function(){
    var sb=document.querySelector('.sidebar'); if(!sb) return;
    sb.classList.toggle('open');
  };

  function attachLoginValidation(){
    try{
      var f=document.querySelector('form[action="dashboard_etudiant.html"], form[action="dashboard_admin.html"], form[action$="dashboard_etudiant.html"]');
      if(!f) return;
      f.addEventListener('submit',function(e){
        var inputs=f.querySelectorAll('input[required]');
        for(var i=0;i<inputs.length;i++){ if(!inputs[i].value.trim()){ e.preventDefault(); inputs[i].focus(); alert('Veuillez remplir tous les champs requis.'); return false; } }
      });
    }catch(err){console.warn('login validation attach failed',err)}
  }

  document.addEventListener('DOMContentLoaded',function(){
    attachLoginValidation();

    // modal overlays: click outside to close if modal-close function exists
    document.querySelectorAll('.modal-overlay').forEach(function(ol){
      ol.addEventListener('click',function(e){
        if(e.target===ol){
          // try common close handlers, be defensive
          if(typeof closeModal === 'function') try{ closeModal(); }catch(e){}
          if(typeof closeEditModal === 'function') try{ closeEditModal(); }catch(e){}
          if(typeof closeConvocModal === 'function') try{ closeConvocModal(); }catch(e){}
          ol.classList.remove('open');
        }
      });
    });

    // small UX: allow 'm' key to toggle sidebar on mobile
    document.addEventListener('keydown',function(e){ if(e.key==='m' || e.key==='M'){ window.FasiChat.toggleSidebar(); } });

    // Valve filters: filter announcement cards by category (Toutes, Urgences, Convocations, Infos, Académique)
    try{
      var chips = document.querySelectorAll('.filter-chip');
      if(chips && chips.length){
        chips.forEach(function(chip){
          chip.addEventListener('click', function(){
            chips.forEach(function(c){ c.classList.remove('active'); });
            chip.classList.add('active');
            var txt = (chip.textContent||'').trim().toLowerCase();
            var key = null;
            if(/toutes|all/i.test(txt)) key = null;
            else if(/urg/i.test(txt)) key = 'URGENT';
            else if(/convoc/i.test(txt)) key = 'CONVOCATION';
            else if(/info/i.test(txt)) key = 'INFORMATION';
            else if(/acad/i.test(txt)) key = 'ACAD';

            var cards = document.querySelectorAll('.annonce-card');
            cards.forEach(function(card){
              try{
                var labelEl = card.querySelector('.ac-cat-label');
                var label = labelEl ? (labelEl.textContent||'').trim().toUpperCase() : '';
                var show = true;
                if(key === null) show = true;
                else if(key === 'ACAD') show = label.indexOf('ACAD') !== -1;
                else show = label === key;
                card.style.display = show ? '' : 'none';
              }catch(e){ /* defensive */ }
            });
          });
        });
      }
    }catch(err){console.warn('filter init failed', err)}
  });

})();
