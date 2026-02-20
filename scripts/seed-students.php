<?php
require_once __DIR__ . '/../config/database.php';

$students = [
    ['STU20250001', 'Kwame', 'Asante', NULL, '2015-03-15', 'male', 'Accra, Ghana', 6],
    ['STU20250002', 'Ama', 'Mensah', 'Akosua', '2016-07-22', 'female', 'Kumasi, Ghana', 5],
    ['STU20250003', 'Kofi', 'Osei', NULL, '2014-01-10', 'male', 'Tema, Ghana', 7],
    ['STU20250004', 'Abena', 'Boateng', 'Serwaa', '2015-11-05', 'female', 'Takoradi, Ghana', 6],
    ['STU20250005', 'Yaw', 'Frimpong', NULL, '2013-05-18', 'male', 'Cape Coast, Ghana', 8],
    ['STU20250006', 'Akua', 'Danso', 'Afia', '2017-02-28', 'female', 'Sunyani, Ghana', 4],
    ['STU20250007', 'Kwesi', 'Agyeman', NULL, '2012-09-14', 'male', 'Tamale, Ghana', 9],
    ['STU20250008', 'Efua', 'Appiah', 'Adwoa', '2016-04-03', 'female', 'Ho, Ghana', 5],
    ['STU20250009', 'Kojo', 'Owusu', NULL, '2011-12-25', 'male', 'Koforidua, Ghana', 10],
    ['STU20250010', 'Adwoa', 'Poku', 'Yaa', '2018-06-17', 'female', 'Bolgatanga, Ghana', 3],
    ['STU20250011', 'Kwabena', 'Adjei', NULL, '2010-08-09', 'male', 'Wa, Ghana', 11],
    ['STU20250012', 'Afua', 'Sarpong', 'Esi', '2014-10-30', 'female', 'Obuasi, Ghana', 7],
    ['STU20250013', 'Yaw', 'Baah', NULL, '2009-04-21', 'male', 'Tarkwa, Ghana', 12],
    ['STU20250014', 'Esi', 'Ankrah', 'Akosua', '2015-08-12', 'female', 'Nsawam, Ghana', 6],
    ['STU20250015', 'Fiifi', 'Quaye', NULL, '2017-01-07', 'male', 'Winneba, Ghana', 4],
    ['STU20250016', 'Akosua', 'Darko', 'Yaa', '2013-03-29', 'female', 'Nkawkaw, Ghana', 8],
    ['STU20250017', 'Nana', 'Amponsah', NULL, '2019-09-11', 'male', 'Ejisu, Ghana', 2],
    ['STU20250018', 'Afia', 'Nyarko', 'Adwoa', '2008-11-23', 'female', 'Techiman, Ghana', 13],
    ['STU20250019', 'Kobby', 'Tetteh', NULL, '2016-05-05', 'male', 'Aflao, Ghana', 5],
    ['STU20250020', 'Serwaa', 'Bonsu', 'Ama', '2012-07-19', 'female', 'Kpando, Ghana', 9],
];

$stmt = $db->prepare("INSERT INTO students (admission_number, first_name, last_name, other_names, dob, gender, address, class_id, admission_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '2025-09-01', 'active')");

$count = 0;
foreach ($students as $s) {
    $stmt->bind_param('sssssssi', $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7]);
    if ($stmt->execute()) {
        $count++;
    }
}

echo "$count students added.\n";
