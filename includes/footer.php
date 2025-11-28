<?php
// Close the main content container and wrapper
?>
            </div><!-- /.container-fluid -->
        </main><!-- /.main-content -->
    </div><!-- /.main-content-wrapper -->
    
    <!-- Footer -->
    <footer class="footer mt-auto py-4">
        <div class="container-fluid px-4">
            <div class="text-center my-2">
                <div>
                    <span>© <?php echo date('Y'); ?> . </span>
                    <span class="text-light">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($page_js)): ?>
        <?php foreach ($page_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <?php if (isset($inline_js)): ?>
        <script>
            <?php echo $inline_js; ?>
        </script>
    <?php endif; ?>
    
    <!-- Add Content Page JavaScript -->
    <?php if (basename($_SERVER['PHP_SELF']) === 'add-content.php'): ?>
        <script>
            // Auto-update status based on publish date
            document.getElementById('publish_date').addEventListener('change', function() {
                const publishDate = new Date(this.value);
                const today = new Date();
                const statusSelect = document.getElementById('status');
                
                if (publishDate > today) {
                    statusSelect.value = 'scheduled';
                } else if (publishDate.toDateString() === today.toDateString()) {
                    statusSelect.value = 'scheduled';
                }
            });
            
            // Content type color preview
            document.getElementById('content_type_id').addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                // You can add visual feedback here based on content type
            });
        </script>
    <?php endif; ?>
    
    <!-- View Content Page JavaScript -->
    <?php if (basename($_SERVER['PHP_SELF']) === 'view-content.php'): ?>
        <script>
            function deleteContent(contentId) {
                if (confirm('Are you sure you want to delete this content entry? This action cannot be undone.')) {
                    // Create a form and submit it
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'delete-content.php';
                    
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'content_id';
                    idInput.value = contentId;
                    
                    form.appendChild(idInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        </script>
    <?php endif; ?>
    
    <!-- Edit Content Page JavaScript -->
    <?php if (basename($_SERVER['PHP_SELF']) === 'edit-content.php'): ?>
        <script>
            // Auto-update status based on publish date
            document.getElementById('publish_date').addEventListener('change', function() {
                const publishDate = new Date(this.value);
                const today = new Date();
                const statusSelect = document.getElementById('status');
                
                if (publishDate > today) {
                    statusSelect.value = 'scheduled';
                } else if (publishDate.toDateString() === today.toDateString()) {
                    statusSelect.value = 'scheduled';
                }
            });
        </script>
    <?php endif; ?>
</body>
</html>
