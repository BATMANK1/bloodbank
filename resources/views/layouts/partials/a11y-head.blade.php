{{-- Applies the saved accessibility options before the page is drawn, so there is no flash. --}}
<script>
    (function () {
        try {
            ['a11y-large-text', 'a11y-high-contrast'].forEach(function (name) {
                if (localStorage.getItem(name) === '1') {
                    document.documentElement.classList.add(name);
                }
            });
        } catch (e) {}
    })();
</script>
