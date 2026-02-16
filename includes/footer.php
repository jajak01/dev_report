        </main>
        <footer class="footer">
            <div class="footer-content">
                <p>&copy; <?php echo date('Y'); ?> Developer Reporting System. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
        function previewImage(input) {
            const previewContainer = document.getElementById('image-preview');
            previewContainer.innerHTML = '';

            if (input.files && input.files[0]) {
                const file = input.files[0];

                // Validate file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size exceeds 5MB limit.');
                    input.value = '';
                    return;
                }

                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();

                reader.onload = function(e) {
                    const preview = document.createElement('div');
                    preview.className = 'image-preview';
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Image preview">
                        <span class="image-name">${file.name}</span>
                        <span class="image-size">${(file.size / 1024).toFixed(2)} KB</span>
                        <button type="button" class="remove-image" onclick="removeImage(this)">
                            <i class="fas fa-times"></i> Remove
                        </button>
                    `;
                    previewContainer.appendChild(preview);
                };

                reader.readAsDataURL(file);
            }
        }

        function removeImage(button) {
            const preview = button.parentElement;
            const input = document.getElementById('image');
            input.value = '';
            preview.remove();
        }
    </script>
</body>
</html>
