</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleThreadForm() {
    const form = document.getElementById('thread-form');

    if (!form) return;

    const current = window.getComputedStyle(form).display;
    form.style.display = (current === 'none') ? 'block' : 'none';
}
</script>
</body>
</html>