    </main>

    <!-- Global Citation Modal -->
    <div id="citationModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i data-lucide="quote" class="w-5 h-5 text-blue-400"></i>
                    <h3 class="font-bold text-base"><?php echo __('citation_title'); ?></h3>
                </div>
                <button onclick="closeCitationModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Format APA (7th Edition)</label>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-700 font-mono text-xs leading-relaxed" id="apaCitation"></div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Format IEEE</label>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-700 font-mono text-xs leading-relaxed" id="ieeeCitation"></div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Format BibTeX</label>
                    <pre class="p-3 bg-slate-900 text-slate-200 rounded-xl text-xs overflow-x-auto leading-relaxed" id="bibtexCitation"></pre>
                </div>
                <div class="pt-2 flex justify-end space-x-2">
                    <button onclick="copyCitationText()" class="inline-flex items-center space-x-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        <i data-lucide="copy" class="w-4 h-4"></i>
                        <span>Salin Sitasi</span>
                    </button>
                    <button onclick="closeCitationModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-xl transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Global PDF Preview Modal -->
    <div id="pdfModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 hidden flex flex-col p-2 sm:p-6">
        <div class="bg-white rounded-2xl w-full h-full shadow-2xl border border-slate-700 flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="px-5 py-3 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center space-x-3 overflow-hidden">
                    <div class="w-8 h-8 rounded-lg bg-rose-600 text-white flex items-center justify-center flex-shrink-0">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                    </div>
                    <div class="truncate">
                        <h4 id="pdfModalTitle" class="text-sm font-bold truncate">Pratinjau Dokumen PDF</h4>
                        <p class="text-[11px] text-slate-400">PDF In-Browser Reader • Repositori FST</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2 flex-shrink-0">
                    <a id="pdfModalExternalLink" href="#" target="_blank" class="px-3 py-1.5 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg transition inline-flex items-center space-x-1">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline"><?php echo __('fullscreen'); ?></span>
                    </a>
                    <button onclick="closePdfModal()" class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
            <!-- Modal Iframe Container -->
            <div class="flex-grow bg-slate-100 relative">
                <iframe id="pdfModalIframe" src="about:blank" class="w-full h-full border-0"></iframe>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 border-t border-slate-800 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                <!-- Col 1: About -->
                <div class="md:col-span-5 space-y-4">
                    <div class="flex items-center space-x-3">
                        <img
                            src="<?php echo url('assets/images/logo-fst.jpg'); ?>"
                            alt="Logo Fakultas Sains dan Teknologi UIN Jakarta"
                            class="w-10 h-10 rounded-full object-cover bg-white p-0.5 ring-2 ring-amber-400/50 shadow-sm"
                        >
                        <div>
                            <span class="text-white font-extrabold text-lg tracking-tight block leading-none">REPO-FST</span>
                            <span class="text-[11px] text-slate-400">UIN Syarif Hidayatullah Jakarta</span>
                        </div>
                    </div>
                    <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                        <?php echo __('app_tagline'); ?>. Mengakomodasi publikasi karya ilmiah seluruh civitas akademika Fakultas Sains dan Teknologi.
                    </p>
                    <div class="pt-2 text-xs text-slate-500">
                        Proyek Akhir Mata Kuliah Pemrograman Berbasis Platform (PBP)
                    </div>
                </div>

                <!-- Col 2: Kategori -->
                <div class="md:col-span-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200 mb-4"><?php echo __('nav_categories'); ?></h4>
                    <ul class="space-y-2 text-sm">
                        <?php foreach (array_slice($navCategories, 0, 5) as $cat): ?>
                            <li>
                                <a href="<?php echo url('browse.php?category=' . $cat['id']); ?>" class="hover:text-blue-400 transition">
                                    <?php echo htmlspecialchars($currentLang === 'en' ? $cat['name_en'] : $cat['name_id']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Col 3: Program Studi FST (Lengkap 8 Prodi) -->
                <div class="md:col-span-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200 mb-4"><?php echo __('nav_prodi'); ?> FST (8 Prodi)</h4>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
                        <?php foreach ($navProdis as $prodi): ?>
                            <li>
                                <a href="<?php echo url('browse.php?prodi=' . $prodi['id']); ?>" class="hover:text-blue-400 transition flex items-center gap-2 group">
                                    <span class="px-1.5 py-0.5 min-w-[38px] text-center rounded bg-slate-800 border border-slate-700 text-[10px] font-bold text-slate-300 group-hover:border-blue-500/60 group-hover:text-blue-300 transition flex-shrink-0">
                                        <?php echo htmlspecialchars($prodi['code']); ?>
                                    </span>
                                    <span class="truncate"><?php echo htmlspecialchars($currentLang === 'en' ? $prodi['name_en'] : $prodi['name_id']); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="mt-12 pt-8 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500">
                <p>&copy; <?php echo date('Y'); ?> <?php echo __('faculty_name'); ?>. All rights reserved.</p>
                <p class="mt-2 sm:mt-0">Digital Repository System • PBP Proyek Akhir</p>
            </div>
        </div>
    </footer>

    <!-- Initialize Lucide Icons & Global Scripts -->
    <script>
        lucide.createIcons();

        // Mobile menu toggle
        var mobileBtn = document.getElementById('mobileMenuBtn');
        var mobileMenu = document.getElementById('mobileMenu');
        if (mobileBtn && mobileMenu) {
            mobileBtn.addEventListener('click', function() {
                mobileMenu.classList.toggle('hidden');
            });
        }

        // Navbar dropdown click toggle & outside-click close
        function toggleNavDropdown(btn) {
            var parent = btn.closest('.nav-dropdown');
            if (!parent) return;
            var wasOpen = parent.classList.contains('is-open');
            document.querySelectorAll('.nav-dropdown.is-open').forEach(function(el) {
                el.classList.remove('is-open');
            });
            if (!wasOpen) {
                parent.classList.add('is-open');
            }
        }
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-dropdown')) {
                document.querySelectorAll('.nav-dropdown.is-open').forEach(function(el) {
                    el.classList.remove('is-open');
                });
            }
        });

        // PDF Modal Functions
        function openPdfModal(url, title) {
            document.getElementById('pdfModalTitle').textContent = title || 'Pratinjau Dokumen PDF';
            document.getElementById('pdfModalIframe').src = url;
            document.getElementById('pdfModalExternalLink').href = url;
            document.getElementById('pdfModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
        }

        function closePdfModal() {
            document.getElementById('pdfModal').classList.add('hidden');
            document.getElementById('pdfModalIframe').src = 'about:blank';
            document.body.style.overflow = 'auto';
        }

        // Citation Modal Functions
        var activeCitationText = '';
        function showCitationModal(title, authors, year, category, url) {
            var apa = authors + ' (' + year + '). ' + title + '. ' + category + ', Fakultas Sains dan Teknologi.';
            var ieee = authors + ', "' + title + '," ' + category + ', Fak. Sains dan Teknologi, ' + year + '.';
            var bibtex = '@article{fst_' + year + ',\n  author = {' + authors + '},\n  title = {' + title + '},\n  year = {' + year + '},\n  journal = {Digital Repository FST}\n}';

            document.getElementById('apaCitation').textContent = apa;
            document.getElementById('ieeeCitation').textContent = ieee;
            document.getElementById('bibtexCitation').textContent = bibtex;
            activeCitationText = apa;

            document.getElementById('citationModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeCitationModal() {
            document.getElementById('citationModal').classList.add('hidden');
        }

        function copyCitationText() {
            if (activeCitationText) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(activeCitationText).then(function() {
                        alert('Sitasi berhasil disalin ke clipboard!');
                    });
                } else {
                    alert('Sitasi: ' + activeCitationText);
                }
            }
        }

        // Quick Bookmark AJAX Toggle
        function toggleBookmark(docId, btnElement) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?php echo url("bookmark.php"); ?>', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var data = JSON.parse(xhr.responseText);
                    if (data.status === 'success') {
                        if (data.bookmarked) {
                            btnElement.classList.add('text-amber-500', 'fill-amber-500');
                            btnElement.classList.remove('text-slate-400');
                        } else {
                            btnElement.classList.remove('text-amber-500', 'fill-amber-500');
                            btnElement.classList.add('text-slate-400');
                        }
                    } else if (data.status === 'unauthorized') {
                        window.location.href = '<?php echo url("login.php"); ?>';
                    }
                }
            };
            xhr.send('document_id=' + encodeURIComponent(docId));
        }
    </script>
</body>
</html>
