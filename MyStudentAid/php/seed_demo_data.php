<?php
// Adds a repeat-safe demonstration dataset without deleting existing records.
$demoPassword = password_hash('Demo@12345', PASSWORD_DEFAULT);

$students = [
    ['B022310146','Muhammad Danish Bin Azlan','danish.azlan@demo.mystudentaid.local','Bachelor of Information Technology',2,2800,3.62,'Melaka'],
    ['B022310147','Nur Izzati Binti Hamdan','izzati.hamdan@demo.mystudentaid.local','Bachelor of Computer Science',3,4100,3.81,'Johor'],
    ['B022310148','Amirul Hakim Bin Rosli','amirul.rosli@demo.mystudentaid.local','Bachelor of Electrical Engineering',2,5200,3.12,'Negeri Sembilan'],
    ['B022310149','Siti Hajar Binti Zulkifli','hajar.zulkifli@demo.mystudentaid.local','Bachelor of Mechanical Engineering',1,1900,3.25,'Melaka'],
    ['B022310150','Farhan Bin Abdullah','farhan.abdullah@demo.mystudentaid.local','Bachelor of Computer Engineering',4,6500,3.44,'Selangor'],
    ['B022310151','Nur Syafiqah Binti Ismail','syafiqah.ismail@demo.mystudentaid.local','Bachelor of Technology Management',2,3500,3.91,'Melaka'],
    ['B022310152','Daniel Tan Wei Jian','daniel.tan@demo.mystudentaid.local','Bachelor of Computer Science',3,4700,3.08,'Penang'],
    ['B022310153','Aisyah Binti Mohamad','aisyah.mohamad@demo.mystudentaid.local','Bachelor of Civil Engineering',1,2300,3.70,'Kedah'],
    ['B022310154','Mohd Firdaus Bin Yusof','firdaus.yusof@demo.mystudentaid.local','Bachelor of Electrical Engineering',3,3000,2.88,'Melaka'],
    ['B022310155','Lee Jia Hui','jia.hui.lee@demo.mystudentaid.local','Bachelor of Information Technology',2,5800,3.55,'Johor'],
    ['B022310156','Nur Amalina Binti Saad','amalina.saad@demo.mystudentaid.local','Bachelor of Computer Engineering',4,2600,3.96,'Perak'],
    ['B022310157','Arif Danish Bin Khairul','arif.danish@demo.mystudentaid.local','Bachelor of Mechanical Engineering',2,3900,3.20,'Pahang'],
    ['B022310158','Kavitha A/P Rajan','kavitha.rajan@demo.mystudentaid.local','Bachelor of Technology Management',3,4400,3.67,'Negeri Sembilan'],
    ['B022310159','Nurul Ain Binti Roslan','nurul.ain@demo.mystudentaid.local','Bachelor of Civil Engineering',2,1600,3.14,'Melaka'],
    ['B022310160','Haziq Bin Mustaffa','haziq.mustaffa@demo.mystudentaid.local','Bachelor of Computer Science',1,7200,3.30,'Selangor'],
    ['B022310161','Chong Mei Ling','mei.ling.chong@demo.mystudentaid.local','Bachelor of Electrical Engineering',4,3300,3.48,'Sarawak'],
    ['B022310162','Nur Afiqah Binti Omar','afiqah.omar@demo.mystudentaid.local','Bachelor of Information Technology',3,2950,2.75,'Melaka'],
    ['B022310163','Syed Amir Bin Syed Hassan','syed.amir@demo.mystudentaid.local','Bachelor of Mechanical Engineering',2,4900,3.85,'Terengganu'],
    ['B022310164','Nadia Binti Kamarudin','nadia.kamarudin@demo.mystudentaid.local','Bachelor of Computer Engineering',1,2100,3.52,'Kelantan'],
    ['B022310165','Ravi A/L Kumar','ravi.kumar@demo.mystudentaid.local','Bachelor of Technology Management',4,5400,3.05,'Johor']
];

$userInsert = $conn->prepare("INSERT INTO users
    (student_id, full_name, email, password_hash, role,
    programme_of_study, year_of_study, household_income,
    cgpa, state, is_active)
    VALUES (?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE
    full_name=VALUES(full_name),
    programme_of_study=VALUES(programme_of_study),
    year_of_study=VALUES(year_of_study),
    household_income=VALUES(household_income),
    cgpa=VALUES(cgpa),
    state=VALUES(state),
    is_active=1");

foreach ($students as $s) {
    $userInsert->bind_param(
        'sssssidds',
        $s[0],
        $s[1],
        $s[2],
        $demoPassword,
        $s[3],
        $s[4],
        $s[5],
        $s[6],
        $s[7]
    );

    $userInsert->execute();
}

$programmes = [
    ['[DEMO] UTeM Student Emergency Assistance','MyStudentAid Demo Dataset','University Aid','Up to RM1,000','For students facing a temporary financial emergency. Demonstration criteria only.','2027-06-30'],
    ['[DEMO] Melaka Higher Education Support','MyStudentAid Demo Dataset','University Aid','Up to RM1,500','For students who are residents of Melaka and meet the sample income limit.','2027-07-31'],
    ['[DEMO] Academic Excellence Award','MyStudentAid Demo Dataset','Scholarship','RM2,500 per year','For students with strong academic performance and a household income within the sample limit.','2027-08-15'],
    ['[DEMO] B40 Student Learning Grant','MyStudentAid Demo Dataset','Scholarship','Up to RM2,000','For students from lower-income households. Demonstration criteria only.','2027-09-15'],
    ['[DEMO] STEM Equipment Assistance','MyStudentAid Demo Dataset','University Aid','Up to RM800','For engineering and computing students who meet the sample CGPA requirement.','2027-05-30'],
    ['[DEMO] Student Welfare Zakat Support','MyStudentAid Demo Dataset','Zakat','Up to RM1,800','For applicants who may qualify for zakat assistance. Final asnaf assessment is not automated.','2027-12-31'],
    ['[DEMO] First-Year Starter Grant','MyStudentAid Demo Dataset','University Aid','RM600 one-off','For first-year students with household income within the sample limit.','2027-04-30'],
    ['[DEMO] Women in Technology Scholarship','MyStudentAid Demo Dataset','Scholarship','RM3,000 per year','For eligible women studying technology or engineering programmes. Demonstration criteria only.','2027-10-31'],
    ['[DEMO] Student Device Support','MyStudentAid Demo Dataset','University Aid','Up to RM1,200','For students who need a device for learning and meet the sample income limit.','2027-11-30'],
    ['[DEMO] Final-Year Project Fund','MyStudentAid Demo Dataset','University Aid','Up to RM1,000','For final-year students with a minimum sample CGPA.','2027-03-31']
];

$programmeInsert = $conn->prepare(
    'INSERT INTO programmes
    (name, provider, category, amount_text, eligibility_text, deadline, is_active)
    SELECT ?, ?, ?, ?, ?, ?, 1
    WHERE NOT EXISTS (
        SELECT 1 FROM programmes WHERE name = ?
    )'
);

foreach ($programmes as $p) {
    $programmeInsert->bind_param(
        'sssssss',
        $p[0],
        $p[1],
        $p[2],
        $p[3],
        $p[4],
        $p[5],
        $p[0]
    );

    $programmeInsert->execute();
}

$ruleMap = [
    '[DEMO] UTeM Student Emergency Assistance' => [
        ['MAX_INCOME','5000','Household income must be RM5,000 or below']
    ],
    '[DEMO] Melaka Higher Education Support' => [
        ['STATE','Melaka','Must be a resident of Melaka'],
        ['MAX_INCOME','6000','Household income must be RM6,000 or below']
    ],
    '[DEMO] Academic Excellence Award' => [
        ['MIN_CGPA','3.50','Minimum CGPA of 3.50'],
        ['MAX_INCOME','8000','Household income must be RM8,000 or below']
    ],
    '[DEMO] B40 Student Learning Grant' => [
        ['MAX_INCOME','4850','Household income must be RM4,850 or below']
    ],
    '[DEMO] STEM Equipment Assistance' => [
        ['MIN_CGPA','3.00','Minimum CGPA of 3.00']
    ],
    '[DEMO] Student Welfare Zakat Support' => [
        ['MAX_INCOME','4000','Household income must be RM4,000 or below (sample screening only)']
    ],
    '[DEMO] First-Year Starter Grant' => [
        ['MAX_INCOME','5000','Household income must be RM5,000 or below']
    ],
    '[DEMO] Women in Technology Scholarship' => [
        ['MIN_CGPA','3.30','Minimum CGPA of 3.30']
    ],
    '[DEMO] Student Device Support' => [
        ['MAX_INCOME','5500','Household income must be RM5,500 or below']
    ],
    '[DEMO] Final-Year Project Fund' => [
        ['MIN_CGPA','3.00','Minimum CGPA of 3.00']
    ]
];

$ruleInsert = $conn->prepare(
    'INSERT INTO eligibility_rules
    (programme_id, rule_type, rule_value, label)
    SELECT ?, ?, ?, ?
    WHERE NOT EXISTS (
        SELECT 1 FROM eligibility_rules
        WHERE programme_id = ?
        AND rule_type = ?
        AND rule_value = ?
        AND label = ?
    )'
);

foreach ($ruleMap as $programmeName => $rules) {
    $findProgramme = $conn->prepare(
        'SELECT id FROM programmes WHERE name = ? LIMIT 1'
    );

    $findProgramme->bind_param('s', $programmeName);
    $findProgramme->execute();

    $programmeRow = $findProgramme->get_result()->fetch_assoc();

    if (!$programmeRow) {
        continue;
    }

    $programmeId = (int)$programmeRow['id'];

    foreach ($rules as $rule) {
        $ruleInsert->bind_param(
            'isssisss',
            $programmeId,
            $rule[0],
            $rule[1],
            $rule[2],
            $programmeId,
            $rule[0],
            $rule[1],
            $rule[2]
        );

        $ruleInsert->execute();
    }
}

// Generate historical application outcomes for charts and admin tables.
$applicationPlan = [
    [0,0,'Approved'],[0,2,'Pending'],[0,3,'Approved'],
    [1,2,'Approved'],[1,4,'Pending'],
    [2,0,'Rejected'],[2,5,'Pending'],
    [3,1,'Approved'],[3,6,'Pending'],
    [4,3,'Rejected'],[4,8,'Pending'],
    [5,2,'Approved'],[5,7,'Pending'],
    [6,0,'Pending'],[6,4,'Approved'],
    [7,1,'Rejected'],[7,6,'Pending'],
    [8,3,'Approved'],[8,5,'Pending'],
    [9,2,'Rejected'],[9,8,'Pending'],
    [10,4,'Approved'],[10,9,'Pending'],
    [11,0,'Pending'],[11,5,'Approved'],
    [12,7,'Approved'],[12,2,'Pending'],
    [13,1,'Approved'],[13,6,'Pending'],
    [14,3,'Rejected'],[14,8,'Pending'],
    [15,4,'Approved'],[15,9,'Pending'],
    [16,0,'Pending'],[16,5,'Rejected'],
    [17,2,'Approved'],[17,7,'Pending'],
    [18,1,'Pending'],[18,6,'Approved'],
    [19,3,'Pending'],[19,8,'Rejected']
];

$appInsert = $conn->prepare(
    "INSERT INTO applications
    (user_id, programme_id, status, submitted_at)
    SELECT ?, ?, ?, ?
    WHERE NOT EXISTS (
        SELECT 1 FROM applications
        WHERE user_id = ? AND programme_id = ?
    )"
);

foreach ($applicationPlan as $index => $entry) {
    [$studentIndex, $programmeIndex, $status] = $entry;

    $studentEmail = $students[$studentIndex][2];
    $programmeName = $programmes[$programmeIndex][0];

    $findUser = $conn->prepare(
        'SELECT id FROM users WHERE email = ? LIMIT 1'
    );

    $findUser->bind_param('s', $studentEmail);
    $findUser->execute();

    $userRow = $findUser->get_result()->fetch_assoc();

    $findProgramme = $conn->prepare(
        'SELECT id FROM programmes WHERE name = ? LIMIT 1'
    );

    $findProgramme->bind_param('s', $programmeName);
    $findProgramme->execute();

    $programmeRow = $findProgramme->get_result()->fetch_assoc();

    if (!$userRow || !$programmeRow) {
        continue;
    }

    $userId = (int)$userRow['id'];
    $programmeId = (int)$programmeRow['id'];

    $submittedAt = date(
        'Y-m-d H:i:s',
        strtotime('-' . (8 + (($index * 7) % 150)) . ' days')
    );

    $appInsert->bind_param(
        'iissii',
        $userId,
        $programmeId,
        $status,
        $submittedAt,
        $userId,
        $programmeId
    );

    $appInsert->execute();
}

// Estimated graduation rules for the four main sample programmes.
$graduationRules = [
    ['Bantuan Kewangan Asasi UTeM', '2027-06', 'Estimated graduation in Jun 2027 or later'],
    ['Biasiswa Yayasan Melaka', '2027-12', 'Estimated graduation in Dec 2027 or later'],
    ['Zakat Pendidikan MAIM', '2027-06', 'Estimated graduation in Jun 2027 or later'],
    ['PTPTN WPP', '2029-09', 'Estimated graduation in Sep 2029 or later (new students)']
];

$graduationInsert = $conn->prepare(
    "INSERT INTO eligibility_rules
    (programme_id, rule_type, rule_value, label)
    SELECT p.id, 'GRAD_AFTER', ?, ?
    FROM programmes p
    WHERE p.name = ?
    AND NOT EXISTS (
        SELECT 1 FROM eligibility_rules r
        WHERE r.programme_id = p.id
        AND r.rule_type = 'GRAD_AFTER'
    )
    LIMIT 1"
);

foreach ($graduationRules as $graduationRule) {
    $graduationInsert->bind_param(
        'sss',
        $graduationRule[1],
        $graduationRule[2],
        $graduationRule[0]
    );

    $graduationInsert->execute();
}

// Sample estimated graduation for students who have none yet.
$conn->query(
    "UPDATE users
    SET expected_graduation = STR_TO_DATE(
        CONCAT(
            YEAR(CURDATE()) + 1 + GREATEST(0, 4 - year_of_study),
            '-06-01'
        ),
        '%Y-%m-%d'
    )
    WHERE role = 'student'
    AND expected_graduation IS NULL
    AND year_of_study IS NOT NULL"
);

// Sample capacity limits for the four main programmes.
$capacities = [
    'Bantuan Kewangan Asasi UTeM' => 10,
    'Biasiswa Yayasan Melaka' => 8,
    'Zakat Pendidikan MAIM' => 6,
    'PTPTN WPP' => 12
];

$capacityUpdate = $conn->prepare(
    'UPDATE programmes SET capacity = ?
    WHERE name = ? AND capacity IS NULL'
);

foreach ($capacities as $programmeName => $capacity) {
    $capacityUpdate->bind_param('is', $capacity, $programmeName);
    $capacityUpdate->execute();
}
?>
