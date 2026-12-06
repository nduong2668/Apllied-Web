<?php
// Automatic database setup. Included by settings.php, so it runs before any page connects.
//  - creates the database `smartcity_db` if it does not exist
//  - creates the tables jobs, eoi, users, about if they do not exist
//  - fills a table with starter data ONLY at the moment that table is first created
// Fast path: if the database and all four tables already exist, it does one quick query and stops.
// If MySQL is not reachable it returns quietly; each page then shows its own connection message.
// Any data update or sciprt changes will require manual table drops

if (!function_exists('pa_ensure_database')) {

    function pa_ensure_database($host, $user, $pwd, $db) {
        static $done = false;                      // run at most once per request
        if ($done) { return; }
        $done = true;

        $driver  = new mysqli_driver();
        $oldMode = $driver->report_mode;           // restore the caller's error mode when finished
        $driver->report_mode = MYSQLI_REPORT_OFF;

        // Only check core tables here; if `eoi` alone is dropped during testing,
        // `process_eoi.php` will create a fresh empty `eoi` table on submission as required.
        $coreTables = ['jobs', 'users', 'about'];

        // ---- fast path: database and core tables already there ----
        $conn = @mysqli_connect($host, $user, $pwd, $db);
        if ($conn) {
            $list  = "'" . implode("','", $coreTables) . "'";
            $res   = mysqli_query($conn, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ($list)");
            $count = $res ? (int)mysqli_fetch_row($res)[0] : 0;
            if ($count === count($coreTables)) {
                mysqli_close($conn);
                $driver->report_mode = $oldMode;
                return;
            }
            mysqli_close($conn);
        }

        // ---- full setup ----
        $conn = @mysqli_connect($host, $user, $pwd);
        if (!$conn) { $driver->report_mode = $oldMode; return; }
        mysqli_set_charset($conn, 'utf8mb4');

        $safeDb = str_replace('`', '', $db);
        mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$safeDb` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        if (!mysqli_select_db($conn, $db)) { mysqli_close($conn); $driver->report_mode = $oldMode; return; }

        $exists = function ($t) use ($conn) {
            $r = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
            return $r && mysqli_num_rows($r) > 0;
        };
        // Insert helper: prepared statement, all values bound as strings
        $insert = function ($table, array $cols, array $rows) use ($conn) {
            $ph  = implode(',', array_fill(0, count($cols), '?'));
            $stmt = mysqli_prepare($conn, "INSERT INTO $table (" . implode(',', $cols) . ") VALUES ($ph)");
            if (!$stmt) { return; }
            foreach ($rows as $row) {
                $vals = array_values($row);
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($vals)), ...$vals);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
        };

        // ---------------- jobs ----------------
        $hadJobs = $exists('jobs');
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS jobs (
            job_id INT(11) NOT NULL AUTO_INCREMENT,
            job_ref VARCHAR(10) NOT NULL,
            title VARCHAR(100) NOT NULL,
            summary TEXT NOT NULL,
            salary VARCHAR(100) NOT NULL,
            reports_to VARCHAR(100) NOT NULL,
            location VARCHAR(100) NOT NULL,
            responsibilities TEXT NOT NULL,
            essential_req TEXT NOT NULL,
            preferable_req TEXT NOT NULL,
            PRIMARY KEY (job_id),
            UNIQUE KEY job_ref (job_ref)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        if (!$hadJobs) {
            $insert('jobs', ['job_ref', 'title', 'summary', 'salary', 'reports_to', 'location', 'responsibilities', 'essential_req', 'preferable_req'], [
        ["FS001", "Senior Full-Stack Engineer", "Architect and deploy real-time transit telematics interfaces and microservices using React, Node.js, and high-performance WebSocket streams.", "AUD 7,000 - 10,000 per month, depending on experience", "Head of Smart Transit & Urban Mobility", "Melbourne / Remote (Hybrid)", "Architect responsive telematics dashboards for municipal transit operators using React.\nBuild high-throughput microservices for real-time vehicle GPS tracking with Node.js.\nIntegrate WebSocket streams for live passenger information systems.\nReview code and mentor junior full-stack developers in spatial data handling.\nWork closely with city planners and product owners to translate requirements into features.", "Bachelor's degree in Computer Science, Software Engineering or related field.\n5+ years of professional full-stack web development experience.\nStrong proficiency in JavaScript (ES6+), React, and Node.js.\nExperience handling real-time data streaming and WebSockets.", "Experience with TypeScript and GIS mapping libraries (Leaflet / Mapbox).\nFamiliarity with containerised deployment via Docker and Kubernetes.\nPrior work in intelligent transportation or telematics systems."],
        ["DO017", "DevOps & Cloud Architect", "Engineer secure, fault-tolerant cloud infrastructures and automated CI/CD pipelines governing critical smart grid SCADA and urban services data.", "AUD 8,000 - 11,500 per month, depending on experience", "Head of Critical Infrastructure & Security", "Melbourne / Remote (Hybrid)", "Design and maintain automated CI/CD pipelines for smart grid and urban data services.\nArchitect fault-tolerant cloud infrastructure on AWS/GCP using Terraform (IaC).\nOperate and scale high-availability Kubernetes clusters for critical SCADA telemetry.\nEnforce strict zero-trust security controls across municipal cloud endpoints.\nLead incident response and post-incident reviews for high-reliability infrastructure.", "Bachelor's degree in Computer Science, IT or a related field.\n5+ years of experience in DevOps, Cloud Engineering, or Systems Architecture.\nHands-on expertise with Docker, Kubernetes, Terraform, and Linux administration.\nStrong knowledge of cloud network security and encryption standards.", "AWS or GCP Solutions Architect / DevOps Professional certification.\nExperience with Grafana, Prometheus, and IoT telemetry monitoring tools.\nUnderstanding of industrial SCADA systems or smart utility networks."],
        ["DT023", "Smart City IoT & Data Engineer", "Develop streaming data pipelines for municipal sensor fleets, microgrid battery storage systems, and urban digital twin visualization dashboards.", "AUD 7,500 - 11,000 per month, depending on experience", "Head of Energy & Environmental Analytics", "Melbourne / Remote", "Build streaming data pipelines ingesting telemetry from thousands of municipal IoT sensors.\nDevelop data models for microgrid battery storage optimization and energy analytics.\nIntegrate spatial data APIs with 3D urban digital twin visualization dashboards.\nMonitor sensor data quality and automate automated anomaly detection workflows.\nCollaborate with environmental scientists and city councils on carbon-reduction metrics.", "Bachelor's or Master's degree in Data Engineering, Computer Science or related field.\n3+ years of professional experience in data engineering or IoT systems.\nStrong Python skills and hands-on experience with Apache Kafka, Spark, or SQL.\nExperience building robust ETL pipelines and handling time-series data.", "Familiarity with MQTT, CoAP, or edge computing protocols.\nExperience with Digital Twin software platforms or 3D geospatial rendering.\nKnowledge of renewable energy systems and smart grid data structures."]
            ]);
        }

        // ---------------- eoi (seeded only on initial database setup) ----------------
        if (!$hadJobs && !$exists('eoi')) {
            mysqli_query($conn, "CREATE TABLE IF NOT EXISTS eoi (
                EOInumber INT(11) NOT NULL AUTO_INCREMENT,
                job_ref VARCHAR(5) NOT NULL,
                first_name VARCHAR(20) NOT NULL,
                last_name VARCHAR(20) NOT NULL,
                dob DATE NOT NULL,
                gender ENUM('female','male','other') NOT NULL,
                street_address VARCHAR(40) NOT NULL,
                suburb VARCHAR(40) NOT NULL,
                state ENUM('VIC','NSW','QLD','NT','WA','SA','TAS','ACT') NOT NULL,
                postcode CHAR(4) NOT NULL,
                email VARCHAR(100) NOT NULL,
                phone VARCHAR(12) NOT NULL,
                skills VARCHAR(255) NOT NULL DEFAULT '',
                other_skills TEXT DEFAULT NULL,
                status ENUM('New','Current','Final') NOT NULL DEFAULT 'New',
                submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (EOInumber)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            $insert('eoi', ['job_ref', 'first_name', 'last_name', 'dob', 'gender', 'street_address', 'suburb', 'state', 'postcode', 'email', 'phone', 'skills', 'other_skills', 'status'], [
        ["FS001", "Duong", "Nguyen", "2005-04-18", "male", "114 Special Street", "Melbourne", "VIC", "3000", "duong.nguyen@example.com", "0412 345 678", "IoT Telemetry, GIS Mapping, Cloud and Edge Computing", "TypeScript, WebSocket transit dashboards, Leaflet spatial visualisations", "New"],
        ["DO017", "Sarah", "Connor", "1996-09-12", "female", "45 Harbour Road", "Sydney", "NSW", "2000", "sarah.connor@example.com", "0423456789", "SCADA, Cloud and Edge Computing", "Terraform IaC, Kubernetes high-availability clusters, Prometheus monitoring", "Current"],
        ["DT023", "Alex", "Tran", "1999-11-25", "other", "18 Mitchell Street", "Darwin", "NT", "0800", "alex.tran@example.com", "08 8901 2345", "IoT Telemetry, Python Data Science", "Apache Kafka streaming pipelines and MQTT microgrid sensor fleets", "Final"]
            ]);
        }

        // ---------------- users ----------------
        $had = $exists('users');
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
            user_id INT(11) NOT NULL AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            locked_until DATETIME DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id),
            UNIQUE KEY username (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        if (!$had) {
            // marker account: admin / admin
            $insert('users', ['username', 'password_hash'], [['admin', password_hash('admin', PASSWORD_DEFAULT)]]);
        }

        // ---------------- about ----------------
        $had = $exists('about');
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS about (
            member_id INT(11) NOT NULL AUTO_INCREMENT,
            member_name VARCHAR(100) NOT NULL,
            part_1 TEXT NOT NULL,
            part_2 TEXT NOT NULL,
            PRIMARY KEY (member_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        if (!$had) {
            $insert('about', ['member_name', 'part_1', 'part_2'], [
                ["Le Anh", "index page","move common element into inc files, job search"],
                ["Nguyen Ngoc Duong", "apply page, input validation","server validate and database"],
                ["Vuong Quan Ngoc Minh", "about page","login, managed page, table auto script"],
                ["Tran An Nguyen", "jobs page","smartcity_db.sql and settings.php"]
            ]);
        }

        mysqli_close($conn);
        $driver->report_mode = $oldMode;
    }
}
