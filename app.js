document.querySelector('.menu-toggle')?.addEventListener('click',()=>document.querySelector('.top-nav')?.classList.toggle('open'));
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',event=>{if(!confirm(el.dataset.confirm))event.preventDefault()}));
document.querySelectorAll('.toast').forEach(el=>setTimeout(()=>el.remove(),4500));
