                </div>
            </div>
        </main>
    </div>
    <script>
        function togglePassword(id, btn) {
            const el = document.getElementById(id);
            if (!el) return;
            const show = el.type === 'password';
            el.type = show ? 'text' : 'password';
            if (btn) btn.textContent = show ? 'Hide' : 'Show';
        }
    </script>
</body>
</html>
