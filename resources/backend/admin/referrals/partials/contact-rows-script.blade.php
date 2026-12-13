<script>
    (function () {
        var list = document.getElementById('contact-rows');
        var add = document.getElementById('add-contact-row');
        var template = document.getElementById('contact-row-template');
        if (!list || !add || !template) {
            return;
        }

        function reindex() {
            list.querySelectorAll('.contact-row').forEach(function (row, index) {
                var marker = row.querySelector('.lms-rooms-row__index');
                if (marker) {
                    marker.textContent = String(index + 1);
                }
                row.querySelectorAll('[name]').forEach(function (input) {
                    input.name = input.name.replace(/contacts\[(?:\d+|__INDEX__)\]/, 'contacts[' + index + ']');
                });
            });
        }

        add.addEventListener('click', function () {
            var wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.trim();
            list.appendChild(wrapper.firstElementChild);
            reindex();
        });

        list.addEventListener('click', function (event) {
            var button = event.target.closest('.remove-contact-row');
            if (!button) {
                return;
            }
            var rows = list.querySelectorAll('.contact-row');
            var row = button.closest('.contact-row');
            if (rows.length === 1) {
                row.querySelectorAll('input').forEach(function (input) {
                    if (input.type === 'hidden') {
                        input.remove();
                        return;
                    }
                    input.value = '';
                });
                return;
            }
            row.remove();
            reindex();
        });
    })();
</script>
