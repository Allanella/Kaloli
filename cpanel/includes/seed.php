<?php
declare(strict_types=1);

function seed_database(PDO $pdo, string $adminPassword): void
{
    $settings = [
        'school_name' => 'St. Kalooli Lwanga SS Mulajje',
        'short_name' => 'St. Kalooli Lwanga',
        'motto' => 'Only the Best is Good Enough',
        'vision' => 'To produce a well Educated, Self Reliant and Patriotic Citizen.',
        'mission' => 'To promote education and Development of the Youth in Partnership with the community.',
        'phone' => '+256 779 268 469',
        'alternative_phone' => '+256 705 400 493',
        'email' => 'skalssm.2013@gmail.com',
        'whatsapp' => '256779268469',
        'location' => 'Mulajje/Ndyalumu Village, Kyampisi Parish, Bamunanika Sub-county, Bamunanika County, Luweero District, Central Uganda',
        'admissions_banner' => 'Admissions Open 2026',
        'founded' => '1986',
    ];
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    $pages = [
        ['about', 'About the school', 'About Us', 'A Catholic-founded, government-aided secondary school in Mulajje Parish.', 'St. Kalooli Lwanga SS Mulajje has served the young people of Mulajje Parish and the wider Luweero community since 1986.'],
        ['history', 'School history', 'Our story', 'From 1986 to today.', 'The school was started by Rev. Sr. Babirye Domitila, then Sr. Mukulu of Mulajje Convent.'],
        ['academics', 'Academics', 'Learning', 'O-Level and A-Level programmes.', 'The school offers the national curriculum with science and arts combinations at A-Level.'],
        ['contact', 'Contact', 'Get in touch', 'Reach the school office.', 'Use the inquiry form or call the school numbers published on this website.'],
    ];
    $pageStmt = $pdo->prepare('INSERT INTO pages (slug, title, eyebrow, intro, body) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = VALUES(title)');
    foreach ($pages as $page) {
        $pageStmt->execute($page);
    }

    $leaders = [
        ['Mr. Lwegaba Emmanuel', 'Headteacher', 'images/LWEGABA EMMANUEL1.JPG.jpeg', 1],
        ['Mr. Ssewanyana Mathias', 'Deputy Headteacher', 'images/Mathias 1.jpeg', 2],
        ['Mr. Kateregga Benedict', 'Deputy Headteacher', 'images/KATEREGGA BENDICT.JPG.jpeg', 3],
        ['Mr. Mulondo Allan', 'Director of Studies', 'images/MULONDO ALLAN.JPG.jpeg', 4],
    ];
    $leaderStmt = $pdo->prepare('INSERT INTO leadership (full_name, role_title, photo_path, group_name, sort_order) VALUES (?, ?, ?, "current", ?)');
    if (!(int) $pdo->query('SELECT COUNT(*) FROM leadership')->fetchColumn()) {
        foreach ($leaders as $leader) {
            $leaderStmt->execute($leader);
        }
    }

    $gallery = [
        ['Agriculture Practicals', 'academics', 'images/agric1.jpeg', 'images/thumbs/agric1.jpg'],
        ['School Parade', 'events', 'images/parade1.jpeg', 'images/thumbs/parade1.jpg'],
        ['MDD Festival', 'mdd', 'images/MDD.jpg', 'images/thumbs/MDD.jpg'],
        ['Parent Engagement', 'events', 'images/PARENTS.jpg', 'images/thumbs/PARENTS.jpg'],
        ['Science Laboratory', 'academics', 'images/lab1.jpeg', 'images/thumbs/lab1.jpg'],
    ];
    $galleryStmt = $pdo->prepare('INSERT INTO gallery_items (title, category, file_path, thumb_path, sort_order) VALUES (?, ?, ?, ?, ?)');
    if (!(int) $pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn()) {
        foreach ($gallery as $i => $item) {
            $galleryStmt->execute([$item[0], $item[1], $item[2], $item[3], $i + 1]);
        }
    }

    $pdo->exec("INSERT IGNORE INTO academic_years (name, is_current) VALUES ('2026', 1)");
    $yearId = (int) $pdo->query("SELECT id FROM academic_years WHERE name = '2026'")->fetchColumn();
    $termStmt = $pdo->prepare('INSERT INTO terms (academic_year_id, name, term_number, is_current) VALUES (?, ?, ?, ?)');
    if (!(int) $pdo->query('SELECT COUNT(*) FROM terms')->fetchColumn()) {
        $termStmt->execute([$yearId, 'Term 1', 1, 1]);
        $termStmt->execute([$yearId, 'Term 2', 2, 0]);
        $termStmt->execute([$yearId, 'Term 3', 3, 0]);
        $termId = (int) $pdo->query('SELECT id FROM terms WHERE is_current = 1')->fetchColumn();
        $assess = $pdo->prepare('INSERT INTO assessments (term_id, name, weight, max_score) VALUES (?, ?, ?, 100)');
        $assess->execute([$termId, 'Beginning of Term', 20]);
        $assess->execute([$termId, 'Mid Term', 20]);
        $assess->execute([$termId, 'End of Term', 60]);
    }

    $classes = [
        ['S.1', 'olevel', 1], ['S.2', 'olevel', 2], ['S.3', 'olevel', 3],
        ['S.4', 'olevel', 4], ['S.5', 'alevel', 5], ['S.6', 'alevel', 6],
    ];
    $classStmt = $pdo->prepare('INSERT IGNORE INTO classes (name, level, sort_order) VALUES (?, ?, ?)');
    foreach ($classes as $class) {
        $classStmt->execute($class);
    }
    $streamStmt = $pdo->prepare('INSERT IGNORE INTO streams (class_id, name) VALUES (?, ?)');
    foreach ($pdo->query('SELECT id FROM classes') as $class) {
        foreach (['A', 'B'] as $stream) {
            $streamStmt->execute([$class['id'], $stream]);
        }
    }

    $subjects = [
        ['English', 'ENG', 'both'], ['Mathematics', 'MTC', 'both'], ['Biology', 'BIO', 'both'],
        ['Physics', 'PHY', 'both'], ['Chemistry', 'CHE', 'both'], ['History', 'HIS', 'both'],
        ['Geography', 'GEO', 'both'], ['CRE', 'CRE', 'both'], ['ICT', 'ICT', 'both'],
        ['Agriculture', 'AGR', 'both'], ['Luganda', 'LUG', 'olevel'], ['Kiswahili', 'KIS', 'olevel'],
        ['Entrepreneurship', 'ENT', 'olevel'], ['Fine Art', 'ART', 'both'], ['Economics', 'ECO', 'alevel'],
        ['Literature', 'LIT', 'alevel'], ['Chinese', 'CHI', 'olevel'],
    ];
    $subjectStmt = $pdo->prepare('INSERT INTO subjects (name, code, level) SELECT ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM subjects WHERE name = ?)');
    foreach ($subjects as $subject) {
        $subjectStmt->execute([$subject[0], $subject[1], $subject[2], $subject[0]]);
    }

    $olevel = [
        [80, 100, 'D1', 1, 'Distinction'], [75, 79.99, 'D2', 2, 'Distinction'],
        [70, 74.99, 'C3', 3, 'Credit'], [65, 69.99, 'C4', 4, 'Credit'],
        [60, 64.99, 'C5', 5, 'Credit'], [55, 59.99, 'C6', 6, 'Credit'],
        [50, 54.99, 'P7', 7, 'Pass'], [45, 49.99, 'P8', 8, 'Pass'],
        [0, 44.99, 'F9', 9, 'Fail'],
    ];
    $alevel = [
        [80, 100, 'A', 6, 'Excellent'], [75, 79.99, 'B', 5, 'Very Good'],
        [70, 74.99, 'C', 4, 'Good'], [65, 69.99, 'D', 3, 'Credit'],
        [60, 64.99, 'E', 2, 'Pass'], [50, 59.99, 'O', 1, 'Subsidiary'],
        [0, 49.99, 'F', 0, 'Fail'],
    ];
    if (!(int) $pdo->query('SELECT COUNT(*) FROM grade_scales')->fetchColumn()) {
        $gradeStmt = $pdo->prepare('INSERT INTO grade_scales (level, min_score, max_score, grade, points, remark) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($olevel as $row) {
            $gradeStmt->execute(['olevel', ...$row]);
        }
        foreach ($alevel as $row) {
            $gradeStmt->execute(['alevel', ...$row]);
        }
    }

    $termId = (int) $pdo->query('SELECT id FROM terms WHERE is_current = 1')->fetchColumn();
    $s1 = (int) $pdo->query("SELECT id FROM classes WHERE name = 'S.1'")->fetchColumn();
    if (!(int) $pdo->query('SELECT COUNT(*) FROM fee_structures')->fetchColumn()) {
        $feeStmt = $pdo->prepare('INSERT INTO fee_structures (academic_year_id, term_id, class_id, boarding_status, item_name, amount) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ([
            ['Tuition', 60000, 'Day'],
            ['ASSHU', 3000, 'Any'],
            ['Development Fee', 40000, 'Any'],
            ['Foundation Fees', 5000, 'Any'],
            ['Lunch', 72000, 'Day'],
        ] as $fee) {
            $feeStmt->execute([$yearId, $termId, $s1, $fee[2], $fee[0], $fee[1]]);
        }
    }

    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $userStmt = $pdo->prepare('INSERT INTO users (full_name, username, email, password_hash, role, must_change_password) VALUES (?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)');
    $userStmt->execute(['System Administrator', 'admin', 'skalssm.2013@gmail.com', $hash, 'admin']);
}
