$(function(){
  // Open and close the navigation on small screens.
  $('#openMenu').on('click',function(){$('#sidebar').addClass('open');$('#overlay').addClass('show');});
  $('#closeMenu,#overlay').on('click',function(){$('#sidebar').removeClass('open');$('#overlay').removeClass('show');});
  // Search and filter programme cards.
  let selectedCategory='All';
  function filterProgrammes(){let term=($('#programmeSearch').val()||'').toLowerCase();$('#programmeList .programme-card').each(function(){let text=$(this).text().toLowerCase();let category=$(this).data('category');$(this).toggle(text.indexOf(term)!==-1&&(selectedCategory==='All'||category===selectedCategory));});}
  $('#programmeSearch').on('input',filterProgrammes);
  $('.filter[data-category]').on('click',function(){selectedCategory=$(this).data('category');$('.filter[data-category]').removeClass('active');$(this).addClass('active');filterProgrammes();});
  // Simple table search for admin lists.
  $('#tableSearch').on('input',function(){let term=$(this).val().toLowerCase();$('.data-table tbody tr').each(function(){$(this).toggle($(this).text().toLowerCase().indexOf(term)!==-1);});});
});