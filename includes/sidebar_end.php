</div><!-- /nexus-content -->

    <!-- Mobile Sidebar Toggle Script -->
    <script>
    function toggleSidebar() {
        document.getElementById('nexusSidebar').classList.toggle('open');
        document.getElementById('sidebarOverlay').classList.toggle('open');
    }

    // Close sidebar on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.getElementById('nexusSidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('open');
        }
    });
    </script>
</div><!-- /nexus-main -->
