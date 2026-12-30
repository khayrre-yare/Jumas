document.addEventListener('DOMContentLoaded',()=>{
 const toggle=document.querySelector('[data-menu-toggle]');
 const sidebar=document.getElementById('sidebar');
 if(toggle&&sidebar) toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));
 const accordion=document.querySelector('[data-accordion-toggle]');
 if(accordion) accordion.addEventListener('click',()=>{const group=accordion.closest('.nav-accordion');const submenu=group.querySelector('.nav-submenu');const open=group.classList.toggle('open');submenu.hidden=!open;accordion.setAttribute('aria-expanded',String(open));});
 const search=document.getElementById('globalSearch');
 if(search) search.addEventListener('input',()=>{
   const q=search.value.toLowerCase();
   document.querySelectorAll('table[data-searchable] tbody tr').forEach(row=>{
     row.hidden=!row.innerText.toLowerCase().includes(q);
   });
 });
 document.querySelectorAll('form[onsubmit]').forEach(form=>form.addEventListener('submit',e=>{
   if(!confirm('Are you sure you want to continue?')) e.preventDefault();
 }));
});
