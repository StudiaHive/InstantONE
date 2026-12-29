/* InstantONE: tap/click on the copyright sign toggles the hidden attribution (touch devices) */
(function(){
  document.addEventListener('click', function(e){
    var t = e.target.closest ? e.target.closest('.ione-origin') : null;
    var open = document.querySelectorAll('.ione-origin.is-open');
    for (var i = 0; i < open.length; i++) { if (open[i] !== t) { open[i].classList.remove('is-open'); } }
    if (t) { e.preventDefault(); t.classList.toggle('is-open'); }
  });
})();
