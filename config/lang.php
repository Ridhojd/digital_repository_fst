<?php
/**
 * Language Localization System (Bilingual: ID & EN)
 * Digital Repository Fakultas Sains dan Teknologi
 * Modern PHP 8.x Architecture
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['app_lang'])) {
    $_SESSION['app_lang'] = 'id';
}

$translations = [
    'id' => [
        // App & Meta
        'app_name' => 'Digital Repository FST',
        'faculty_name' => 'Fakultas Sains dan Teknologi',
        'app_tagline' => 'Pusat Arsip Digital Karya Ilmiah, Jurnal, Skripsi & Penelitian Civitas Akademika FST',
        
        // Navigation
        'nav_home' => 'Beranda',
        'nav_browse' => 'Katalog Repositori',
        'nav_categories' => 'Kategori',
        'nav_prodi' => 'Program Studi',
        'nav_upload' => 'Unggah Dokumen',
        'nav_dashboard' => 'Dashboard',
        'nav_bookmarks' => 'Favorit Saya',
        'nav_history' => 'Riwayat Akses',
        'nav_login' => 'Masuk',
        'nav_register' => 'Daftar Akun',
        'nav_logout' => 'Keluar',
        'nav_admin' => 'Admin Panel',
        'nav_manage_docs' => 'Kelola Dokumen',
        'nav_manage_users' => 'Kelola Pengguna',
        
        // Search & Filter
        'search_placeholder' => 'Cari judul karya ilmiah, nama penulis, kata kunci, atau abstrak...',
        'search_btn' => 'Cari Dokumen',
        'filter_all' => 'Semua',
        'filter_category' => 'Filter Kategori',
        'filter_prodi' => 'Filter Program Studi',
        'filter_year' => 'Filter Tahun',
        'sort_by' => 'Urutkan Berdasarkan',
        'sort_latest' => 'Terbaru Ditambahkan',
        'sort_oldest' => 'Terlama',
        'sort_popular' => 'Paling Sering Dibaca',
        'sort_downloads' => 'Paling Banyak Diunduh',
        'showing_results' => 'Menampilkan',
        'of' => 'dari',
        'documents' => 'dokumen',
        'no_documents_found' => 'Tidak ada dokumen yang sesuai dengan kriteria pencarian.',
        'reset_filter' => 'Reset Filter',
        
        // Document Details
        'doc_authors' => 'Penulis / Peneliti',
        'doc_year' => 'Tahun Terbit',
        'doc_category' => 'Kategori Dokumen',
        'doc_prodi' => 'Program Studi',
        'doc_keywords' => 'Kata Kunci',
        'doc_abstract' => 'Abstrak',
        'doc_uploaded_by' => 'Diunggah oleh',
        'doc_upload_date' => 'Tanggal Unggah',
        'doc_file_size' => 'Ukuran File',
        'doc_views' => 'kali dibaca',
        'doc_downloads' => 'kali diunduh',
        'btn_read_pdf' => 'Baca Dokumen (Preview PDF)',
        'btn_download_pdf' => 'Unduh PDF',
        'btn_bookmark' => 'Simpan ke Favorit',
        'btn_bookmarked' => 'Tersimpan di Favorit',
        'btn_edit' => 'Edit Dokumen',
        'btn_delete' => 'Hapus Dokumen',
        'btn_cite' => 'Kutipan / Sitasi',
        'citation_title' => 'Sitasi Dokumen Akademik',
        'copied_to_clipboard' => 'Sitasi berhasil disalin ke clipboard!',
        'pdf_preview_title' => 'Pratinjau Dokumen PDF',
        'close_preview' => 'Tutup Pratinjau',
        'fullscreen' => 'Layar Penuh',
        
        // Rating & Reviews
        'reviews_title' => 'Rating & Ulasan Pembaca',
        'write_review' => 'Tulis Ulasan & Beri Rating',
        'rate_doc' => 'Beri Rating Anda',
        'comment_placeholder' => 'Bagikan pendapat atau manfaat referensi dokumen ini...',
        'btn_submit_review' => 'Kirim Ulasan',
        'no_reviews_yet' => 'Belum ada ulasan untuk dokumen ini. Jadilah yang pertama memberikan ulasan!',
        'average_rating' => 'Rating Rata-rata',
        'based_on' => 'Berdasarkan',
        'reviews_count' => 'ulasan',
        
        // Dashboard & Stats
        'stats_total_docs' => 'Total Dokumen',
        'stats_total_views' => 'Total Pembaca',
        'stats_total_downloads' => 'Total Unduhan',
        'stats_total_users' => 'Total Pengguna',
        'chart_by_category' => 'Distribusi Dokumen per Kategori',
        'chart_by_prodi' => 'Distribusi Dokumen per Program Studi FST',
        'recent_uploads' => 'Dokumen Terbaru',
        'my_uploads' => 'Dokumen Unggahan Saya',
        
        // Forms & CRUD
        'form_title' => 'Judul Dokumen Lengkap',
        'form_authors' => 'Nama Penulis (pisahkan dengan koma jika lebih dari 1)',
        'form_year' => 'Tahun Rilis / Penyelesaian',
        'form_category' => 'Pilih Kategori',
        'form_prodi' => 'Pilih Program Studi FST',
        'form_abstract' => 'Abstrak Dokumen',
        'form_keywords' => 'Kata Kunci (pisahkan dengan koma)',
        'form_pdf_file' => 'Pilih File Dokumen (Wajib format PDF, maks 25MB)',
        'btn_save' => 'Simpan Dokumen',
        'btn_update' => 'Perbarui Dokumen',
        'btn_cancel' => 'Batal',
        
        // Auth
        'auth_login_title' => 'Masuk ke Repositori',
        'auth_login_sub' => 'Gunakan akun FST Anda untuk mengunggah dan mengelola dokumen',
        'auth_register_title' => 'Daftar Akun Baru',
        'auth_register_sub' => 'Bergabunglah dengan komunitas ilmiah FST',
        'auth_fullname' => 'Nama Lengkap',
        'auth_username' => 'Username',
        'auth_email' => 'Alamat Email Kampus',
        'auth_password' => 'Kata Sandi',
        'auth_confirm_password' => 'Konfirmasi Kata Sandi',
        'auth_prodi_select' => 'Asal Program Studi',
        'auth_no_account' => 'Belum punya akun?',
        'auth_have_account' => 'Sudah punya akun?',
        'auth_login_now' => 'Masuk sekarang',
        'auth_register_now' => 'Daftar di sini',
        
        // Alerts
        'alert_login_success' => 'Selamat datang kembali, %s!',
        'alert_login_failed' => 'Username atau password yang Anda masukkan salah.',
        'alert_logout_success' => 'Anda telah berhasil keluar dari sistem.',
        'alert_register_success' => 'Pendaftaran akun berhasil! Silakan login.',
        'alert_upload_success' => 'Dokumen akademik berhasil diunggah ke repositori!',
        'alert_update_success' => 'Data dokumen berhasil diperbarui!',
        'alert_delete_success' => 'Dokumen berhasil dihapus dari repositori!',
        'alert_permission_denied' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
        'alert_login_required' => 'Silakan masuk terlebih dahulu untuk mengakses fitur ini.'
    ],
    
    'en' => [
        // App & Meta
        'app_name' => 'FST Digital Repository',
        'faculty_name' => 'Faculty of Science and Technology',
        'app_tagline' => 'Digital Academic Repository for Journals, Theses, Articles & Research Papers of FST',
        
        // Navigation
        'nav_home' => 'Home',
        'nav_browse' => 'Browse Repository',
        'nav_categories' => 'Categories',
        'nav_prodi' => 'Study Programs',
        'nav_upload' => 'Upload Document',
        'nav_dashboard' => 'Dashboard',
        'nav_bookmarks' => 'My Bookmarks',
        'nav_history' => 'Reading History',
        'nav_login' => 'Sign In',
        'nav_register' => 'Register',
        'nav_logout' => 'Sign Out',
        'nav_admin' => 'Admin Panel',
        'nav_manage_docs' => 'Manage Documents',
        'nav_manage_users' => 'Manage Users',
        
        // Search & Filter
        'search_placeholder' => 'Search by academic title, author name, keywords, or abstract...',
        'search_btn' => 'Search',
        'filter_all' => 'All',
        'filter_category' => 'Filter by Category',
        'filter_prodi' => 'Filter by Study Program',
        'filter_year' => 'Filter by Year',
        'sort_by' => 'Sort By',
        'sort_latest' => 'Latest Added',
        'sort_oldest' => 'Oldest',
        'sort_popular' => 'Most Viewed',
        'sort_downloads' => 'Most Downloaded',
        'showing_results' => 'Showing',
        'of' => 'of',
        'documents' => 'documents',
        'no_documents_found' => 'No documents matched your search criteria.',
        'reset_filter' => 'Reset Filters',
        
        // Document Details
        'doc_authors' => 'Authors / Researchers',
        'doc_year' => 'Publication Year',
        'doc_category' => 'Document Category',
        'doc_prodi' => 'Study Program',
        'doc_keywords' => 'Keywords',
        'doc_abstract' => 'Abstract',
        'doc_uploaded_by' => 'Uploaded by',
        'doc_upload_date' => 'Upload Date',
        'doc_file_size' => 'File Size',
        'doc_views' => 'views',
        'doc_downloads' => 'downloads',
        'btn_read_pdf' => 'Read Document (Preview PDF)',
        'btn_download_pdf' => 'Download PDF',
        'btn_bookmark' => 'Add to Bookmarks',
        'btn_bookmarked' => 'Saved in Bookmarks',
        'btn_edit' => 'Edit Document',
        'btn_delete' => 'Delete Document',
        'btn_cite' => 'Cite / Citation',
        'citation_title' => 'Academic Citation',
        'copied_to_clipboard' => 'Citation copied to clipboard!',
        'pdf_preview_title' => 'PDF Document Preview',
        'close_preview' => 'Close Preview',
        'fullscreen' => 'Fullscreen',
        
        // Rating & Reviews
        'reviews_title' => 'Ratings & Reviews',
        'write_review' => 'Write a Review & Rate',
        'rate_doc' => 'Your Rating',
        'comment_placeholder' => 'Share your thoughts or research notes on this document...',
        'btn_submit_review' => 'Submit Review',
        'no_reviews_yet' => 'No reviews yet for this document. Be the first to share your thoughts!',
        'average_rating' => 'Average Rating',
        'based_on' => 'Based on',
        'reviews_count' => 'reviews',
        
        // Dashboard & Stats
        'stats_total_docs' => 'Total Documents',
        'stats_total_views' => 'Total Reads',
        'stats_total_downloads' => 'Total Downloads',
        'stats_total_users' => 'Total Users',
        'chart_by_category' => 'Documents by Category',
        'chart_by_prodi' => 'Documents by FST Study Program',
        'recent_uploads' => 'Recent Submissions',
        'my_uploads' => 'My Uploaded Documents',
        
        // Forms & CRUD
        'form_title' => 'Full Document Title',
        'form_authors' => 'Author Name(s) (comma separated)',
        'form_year' => 'Year of Completion / Release',
        'form_category' => 'Select Category',
        'form_prodi' => 'Select Study Program',
        'form_abstract' => 'Document Abstract',
        'form_keywords' => 'Keywords (comma separated)',
        'form_pdf_file' => 'Choose Document File (PDF only, max 25MB)',
        'btn_save' => 'Save Document',
        'btn_update' => 'Update Document',
        'btn_cancel' => 'Cancel',
        
        // Auth
        'auth_login_title' => 'Sign In to Repository',
        'auth_login_sub' => 'Use your FST academic account to manage documents',
        'auth_register_title' => 'Create New Account',
        'auth_register_sub' => 'Join the FST academic and research community',
        'auth_fullname' => 'Full Name',
        'auth_username' => 'Username',
        'auth_email' => 'Campus Email Address',
        'auth_password' => 'Password',
        'auth_confirm_password' => 'Confirm Password',
        'auth_prodi_select' => 'Study Program Affiliation',
        'auth_no_account' => "Don't have an account?",
        'auth_have_account' => 'Already have an account?',
        'auth_login_now' => 'Sign In now',
        'auth_register_now' => 'Register here',
        
        // Alerts
        'alert_login_success' => 'Welcome back, %s!',
        'alert_login_failed' => 'Invalid username or password.',
        'alert_logout_success' => 'You have successfully signed out.',
        'alert_register_success' => 'Account created successfully! Please sign in.',
        'alert_upload_success' => 'Document successfully uploaded to repository!',
        'alert_update_success' => 'Document details updated successfully!',
        'alert_delete_success' => 'Document deleted from repository!',
        'alert_permission_denied' => 'You do not have permission to perform this action.',
        'alert_login_required' => 'Please sign in to access this feature.'
    ]
];

function __($key, ...$params) {
    global $translations;
    $lang = $_SESSION['app_lang'] ?? 'id';
    $text = $translations[$lang][$key] ?? ($translations['id'][$key] ?? $key);
    
    if (!empty($params)) {
        return sprintf($text, ...$params);
    }
    return $text;
}

function current_lang() {
    return $_SESSION['app_lang'] ?? 'id';
}
