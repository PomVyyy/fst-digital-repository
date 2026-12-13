<?php
/**
 * Sample Academic Documents & Valid PDF Generator
 * Creates real, browser-readable PDF files in uploads/documents/ and seeds demo rows.
 */

declare(strict_types=1);

/**
 * Generates a valid single-page PDF file containing wrapped academic metadata & abstract.
 */
function generateAcademicPdfFile(string $destPath, array $doc): int
{
    $escapePdfText = static function (string $text): string {
        // Convert common UTF-8 chars to ASCII-safe representation for standard Type1 Helvetica
        $clean = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($clean === false) {
            $clean = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    };

    $lines = [];
    $lines[] = ['font' => 'F2', 'size' => 11, 'text' => 'FAKULTAS SAINS DAN TEKNOLOGI - DIGITAL REPOSITORY'];
    $lines[] = ['font' => 'F1', 'size' => 9,  'text' => str_repeat('-', 78)];
    $lines[] = ['font' => 'F2', 'size' => 15, 'text' => ''];

    foreach (explode("\n", wordwrap($doc['title'], 56, "\n", true)) as $tLine) {
        $lines[] = ['font' => 'F2', 'size' => 14, 'text' => $tLine];
    }

    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Author       : ' . $doc['author']];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Category     : ' . $doc['category'] . ' (' . $doc['publication_year'] . ')'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Study Program: ' . $doc['prodi_label']];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Keywords     : ' . $doc['keywords']];
    $lines[] = ['font' => 'F1', 'size' => 9,  'text' => str_repeat('-', 78)];
    $lines[] = ['font' => 'F2', 'size' => 11, 'text' => 'ABSTRACT'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];

    foreach (explode("\n", wordwrap($doc['abstract'], 82, "\n", true)) as $aLine) {
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => $aLine];
    }

    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];
    $lines[] = ['font' => 'F2', 'size' => 11, 'text' => '1. INTRODUCTION'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'This academic document is archived in the FST Digital Repository as part of'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'the Faculty of Science and Technology open knowledge initiative.'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Readers may preview this PDF directly in the browser or download a copy'];
    $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'for academic reference and citation purposes.'];

    $stream = "BT\n";
    $y = 770;
    foreach ($lines as $item) {
        if ($y < 60) {
            break;
        }
        $font = $item['font'];
        $size = $item['size'];
        $txt = $escapePdfText($item['text']);
        $stream .= sprintf("/%s %d Tf\n1 0 0 1 54 %d Tm\n(%s) Tj\n", $font, $size, $y, $txt);
        $y -= (int)round($size * 1.45);
    }
    $stream .= "ET\n";

    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $objects[] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

    $dir = dirname($destPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents($destPath, $pdf);
    return strlen($pdf);
}

/**
 * Seeds sample documents, ratings, and bookmarks if the documents table is empty.
 */
function seedSampleDocuments(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $samples = [
        [
            'user_id' => 3,
            'study_program_id' => 1,
            'prodi_label' => 'Teknik Informatika',
            'title' => 'Implementasi Deep Learning untuk Klasifikasi Penyakit Daun Padi Menggunakan Arsitektur MobileNetV2',
            'author' => 'Dr. Nadia Kusuma, M.Kom., Raka Pratama',
            'publication_year' => 2026,
            'category' => 'Jurnal',
            'keywords' => 'Deep Learning, MobileNetV2, Computer Vision, Pertanian Cerdas',
            'abstract' => 'Penelitian ini mengembangkan model klasifikasi penyakit daun padi berbasis Convolutional Neural Network dengan arsitektur MobileNetV2 yang ringan untuk perangkat bergerak. Hasil pengujian pada dataset citra lapangan menunjukkan akurasi validasi sebesar 94,6% dengan waktu inferensi rata-rata 38 milidetik.',
            'file_name' => 'sample_01_mobilenetv2_padi.pdf',
            'original_file_name' => 'Jurnal_MobileNetV2_Daun_Padi.pdf',
            'view_count' => 42,
            'download_count' => 19,
        ],
        [
            'user_id' => 2,
            'study_program_id' => 2,
            'prodi_label' => 'Sistem Informasi',
            'title' => 'Perancangan Sistem Informasi Manajemen Inventaris Laboratorium Berbasis Web Menggunakan Metode Agile Scrum',
            'author' => 'Raka Pratama',
            'publication_year' => 2026,
            'category' => 'Skripsi',
            'keywords' => 'Sistem Informasi, Inventaris Laboratorium, Agile Scrum, PHP MySQL',
            'abstract' => 'Skripsi ini merancang dan mengimplementasikan sistem informasi inventarisasi alat dan bahan laboratorium di Fakultas Sains dan Teknologi menggunakan kerangka kerja Agile Scrum. Pengujian User Acceptance Testing memperoleh skor kepuasan 91,2% dari laboran dan kepala laboratorium.',
            'file_name' => 'sample_02_inventaris_lab_scrum.pdf',
            'original_file_name' => 'Skripsi_Inventaris_Lab_Scrum.pdf',
            'view_count' => 35,
            'download_count' => 14,
        ],
        [
            'user_id' => 3,
            'study_program_id' => 8,
            'prodi_label' => 'Sains Data',
            'title' => 'Analisis Sentimen Opini Publik Terhadap Kebijakan Energi Terbarukan Menggunakan IndoBERT',
            'author' => 'Dr. Nadia Kusuma, M.Kom., Siti Rahmawati',
            'publication_year' => 2025,
            'category' => 'Penelitian',
            'keywords' => 'Analisis Sentimen, IndoBERT, NLP, Energi Terbarukan',
            'abstract' => 'Studi ini mengevaluasi sentimen masyarakat Indonesia di media sosial terhadap transisi energi terbarukan dengan fine-tuning model bahasa IndoBERT. Model mencapai nilai F1-Score 0,89 mengungguli pendekatan TF-IDF dengan SVM sebesar 7,4 poin persentase.',
            'file_name' => 'sample_03_indobert_sentimen.pdf',
            'original_file_name' => 'Penelitian_IndoBERT_Sentimen.pdf',
            'view_count' => 58,
            'download_count' => 27,
        ],
        [
            'user_id' => 3,
            'study_program_id' => 3,
            'prodi_label' => 'Matematika',
            'title' => 'Pemodelan Matematika Penyebaran Penyakit Demam Berdarah dengan Pendekatan Kompartemen SIR-Vector',
            'author' => 'Prof. Hendra Wijaya, M.Si.',
            'publication_year' => 2025,
            'category' => 'Artikel',
            'keywords' => 'Pemodelan Matematika, SIR-Vector, Persamaan Diferensial, Epidemiologi',
            'abstract' => 'Artikel ilmiah ini menganalisis bilangan reproduksi dasar (R0) pada model kompartemen SIR-Vector untuk memprediksi dinamika penyebaran Demam Berdarah Dengue serta efektivitas intervensi pengendalian vektor secara numerik.',
            'file_name' => 'sample_04_model_sir_dbd.pdf',
            'original_file_name' => 'Artikel_Model_SIR_Vector.pdf',
            'view_count' => 24,
            'download_count' => 11,
        ],
        [
            'user_id' => 2,
            'study_program_id' => 4,
            'prodi_label' => 'Biologi',
            'title' => 'Laporan Praktikum dan Survei Keanekaragaman Makroinvertebrata sebagai Bioindikator Kualitas Air Sungai',
            'author' => 'Anisa Putri Lestari',
            'publication_year' => 2025,
            'category' => 'Laporan',
            'keywords' => 'Bioindikator, Makroinvertebrata, Kualitas Air, Ekologi Sungai',
            'abstract' => 'Laporan lapangan ini mendokumentasikan indeks keanekaragaman Shannon-Wiener makroinvertebrata bentik pada tiga stasiun pengamatan sungai untuk mengevaluasi tingkat pencemaran organik dan kondisi ekosistem perairan.',
            'file_name' => 'sample_05_bioindikator_sungai.pdf',
            'original_file_name' => 'Laporan_Bioindikator_Makroinvertebrata.pdf',
            'view_count' => 19,
            'download_count' => 8,
        ],
        [
            'user_id' => 3,
            'study_program_id' => 5,
            'prodi_label' => 'Fisika',
            'title' => 'Karakterisasi Sifat Optik Lapisan Tipis ZnO Doping Aluminium untuk Aplikasi Sel Surya Dye-Sensitized',
            'author' => 'Dr. Bambang Santoso, M.Sc.',
            'publication_year' => 2024,
            'category' => 'Jurnal',
            'keywords' => 'Lapisan Tipis, ZnO:Al, Spektroskopi UV-Vis, Sel Surya',
            'abstract' => 'Penelitian ini mempelajari pengaruh konsentrasi doping aluminium terhadap celah pita optik dan transmitansi lapisan tipis ZnO yang dideposisikan dengan metode sol-gel spin coating pada substrat kaca konduktif.',
            'file_name' => 'sample_06_zno_sel_surya.pdf',
            'original_file_name' => 'Jurnal_ZnO_Doping_Al.pdf',
            'view_count' => 29,
            'download_count' => 15,
        ],
        [
            'user_id' => 2,
            'study_program_id' => 6,
            'prodi_label' => 'Kimia',
            'title' => 'Sintesis Karbon Aktif dari Limbah Tempurung Kelapa sebagai Adsorben Logam Berat Timbal (Pb)',
            'author' => 'Dina Marlina',
            'publication_year' => 2024,
            'category' => 'Skripsi',
            'keywords' => 'Karbon Aktif, Adsorpsi, Logam Berat Pb, Kimia Lingkungan',
            'abstract' => 'Skripsi ini menguji kapasitas adsorpsi karbon aktif teraktivasi H3PO4 dari tempurung kelapa terhadap ion logam berat Pb(II) dalam larutan berair dengan variasi pH, waktu kontak, dan konsentrasi awal menggunakan spektrofotometri serapan atom.',
            'file_name' => 'sample_07_karbon_aktif_pb.pdf',
            'original_file_name' => 'Skripsi_Adsorpsi_Karbon_Aktif.pdf',
            'view_count' => 31,
            'download_count' => 16,
        ],
        [
            'user_id' => 3,
            'study_program_id' => 7,
            'prodi_label' => 'Statistika',
            'title' => 'Peramalan Curah Hujan Bulanan Menggunakan Metode Seasonal ARIMA dan Prophet di Wilayah Jawa Barat',
            'author' => 'Dr. Ratna Dewi, M.Stat.',
            'publication_year' => 2026,
            'category' => 'Penelitian',
            'keywords' => 'SARIMA, Prophet, Deret Waktu, Peramalan Curah Hujan',
            'abstract' => 'Penelitian komparatif ini membandingkan performa akurasi model Seasonal ARIMA dan Facebook Prophet dalam memprediksi curah hujan bulanan selama periode 10 tahun berdasarkan metrik RMSE dan MAPE.',
            'file_name' => 'sample_08_sarima_prophet.pdf',
            'original_file_name' => 'Penelitian_SARIMA_Prophet_Hujan.pdf',
            'view_count' => 22,
            'download_count' => 12,
        ],
    ];

    $insertDoc = $pdo->prepare(
        'INSERT INTO documents (user_id, study_program_id, title, author, publication_year, category, keywords, abstract, file_name, original_file_name, file_size, view_count, download_count, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $now = date('Y-m-d H:i:s');
    foreach ($samples as $idx => $s) {
        $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $s['file_name'];
        $size = generateAcademicPdfFile($dest, $s);
        $ts = date('Y-m-d H:i:s', strtotime('-' . (8 - $idx) . ' days'));
        $insertDoc->execute([
            $s['user_id'],
            $s['study_program_id'],
            $s['title'],
            $s['author'],
            $s['publication_year'],
            $s['category'],
            $s['keywords'],
            $s['abstract'],
            $s['file_name'],
            $s['original_file_name'],
            $size,
            $s['view_count'],
            $s['download_count'],
            $ts,
            $ts,
        ]);
    }

    // Seed sample ratings & comments
    $insertRev = $pdo->prepare(
        'INSERT INTO ratings_comments (user_id, document_id, rating, comment, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertRev->execute([2, 1, 5, 'Sangat membantu sebagai referensi metodologi CNN untuk tugas akhir saya!', $now, $now]);
    $insertRev->execute([1, 1, 5, 'Struktur penulisan dan evaluasi metrik sangat jelas dan terukur.', $now, $now]);
    $insertRev->execute([3, 2, 4, 'Implementasi Scrum dijelaskan runtut dari sprint planning hingga UAT.', $now, $now]);
    $insertRev->execute([2, 3, 5, 'Benchmark IndoBERT vs TF-IDF sangat informatif untuk riset NLP Indonesia.', $now, $now]);

    // Seed a sample bookmark for mahasiswa
    $pdo->prepare('INSERT INTO bookmarks (user_id, document_id, created_at) VALUES (?, ?, ?)')->execute([2, 1, $now]);
    $pdo->prepare('INSERT INTO bookmarks (user_id, document_id, created_at) VALUES (?, ?, ?)')->execute([2, 3, $now]);
}
