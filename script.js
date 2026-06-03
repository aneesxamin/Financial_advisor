<script>
    const fab = document.getElementById('fab-hamburger');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('backdrop');
    const closeBtn = document.getElementById('sidebar-close');

    function openSidebar() {
        sidebar.classList.add('active');
        backdrop.classList.add('active');
        fab.style.display = 'none';  
    }

    function closeSidebar() {
        sidebar.classList.remove('active');
        backdrop.classList.remove('active');
        fab.style.display = 'flex';   
    }

    fab.addEventListener('click', openSidebar);
    closeBtn.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);
    <script>
  const hamburger = document.getElementById('fab-hamburger');
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('backdrop');
  const closeBtn = document.getElementById('sidebar-close');

  function openSidebar(){
    sidebar.classList.add('active');
    backdrop.classList.add('active');
  }

  function closeSidebar(){
    sidebar.classList.remove('active');
    backdrop.classList.remove('active');
  }
</script>
