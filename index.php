<?php // GenAI assistance (OpenAI Codex): PHP includes and site navigation integration. ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pacific Alliances Smart City Consultancy LTD - Developing digital platforms for smart transport, energy monitoring, and urban services management.">
    <meta name="author" content="Pacific Alliances Smart City Consultancy LTD">
    <title>Home - Pacific Alliances Smart City Consultancy LTD</title>
    <link rel="stylesheet" href="styles/styles.css">
    <style>
        .hero-badge-tag {
            display: inline-block;
            background-color: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 14px;
            border: 1px solid rgba(255, 255, 255, 0.4);
        }
    </style>
</head>
<body id="page-home" class="home-page">

    <?php require __DIR__ . '/common/header.inc'; ?>

    <main id="main-content" class="content-wrapper">

        <section id="hero-section" class="hero-banner">
            <div id="hero-container" class="hero-content">
                <span class="hero-badge-tag">G02 Smart City Infrastructure Consultancy</span>
                <h2 id="hero-heading" class="hero-title">Engineering Resilient &amp; Intelligent Urban Futures</h2>
                <p id="hero-description" class="hero-subtitle">
                    Pacific Alliances Smart City Consultancy LTD is an industry-leading infrastructure consultancy working with municipal councils, transit authorities, and utility partners across the Asia-Pacific. We design and deliver next-generation digital platforms for smart transport, real-time energy monitoring, and unified urban services management.
                </p>
                <div id="hero-actions" class="hero-button-group">
                    <a id="hero-btn-explore" class="action-btn primary-btn" href="jobs.php">Explore Open Positions</a>
                    <a id="hero-btn-apply" class="action-btn secondary-btn" href="<?= $siteNavigation['apply']['href'] ?>">Submit Application</a>
                </div>

                <figure class="company-feature-image">
                    <img src="images/smart-city-platform.svg" alt="Pacific Alliances Smart City Command Center and Urban Infrastructure Digital Twin Suite" class="feature-img">
                    <figcaption>Pacific Alliances next-generation Smart City Command Center &amp; Urban Digital Twin platform.</figcaption>
                </figure>
            </div>
        </section>

        <section id="search-section" class="search-form-section">
            <div class="content-box" style="text-align: center; max-width: 820px; margin: 0 auto;">
                <form class="search-form" action="jobs.php" method="get" role="search" novalidate="novalidate">
                    <label for="site-search" class="search-label">Search Open Smart City Consultancy &amp; Urban Infrastructure Roles</label>
                    <div class="search-box-wrapper">
                        <input type="search" id="site-search" name="search" class="search-input" placeholder="e.g. Full-Stack Engineer, DO017, Melbourne">
                        <button type="submit" class="search-button">Search</button>
                    </div>
                </form>
            </div>
        </section>

        <section id="intro-section" class="overview-section">
            <header class="section-header">
                <h2 id="intro-heading" class="section-title">Who We Are</h2>
                <p id="intro-subheading" class="section-subtitle">Transforming metropolitan centers through data-driven infrastructure and smart digital twins</p>
            </header>

            <div id="intro-box-container" class="intro-cards-container">
                <article id="intro-box-transport" class="content-box intro-card">
                    <h3 class="box-title">Smart Transport &amp; Mobility</h3>
                    <p class="box-text">
                        We deploy intelligent transport algorithms, automated traffic signal coordination, and transit fleet telemetry to decongest city corridors and optimize public transit efficiency.
                    </p>
                </article>

                <article id="intro-box-energy" class="content-box intro-card">
                    <h3 class="box-title">Clean Energy &amp; Microgrid Monitoring</h3>
                    <p class="box-text">
                        Our cloud telemetry monitors municipal power grids, distributed solar generation, and battery storage systems in real-time, drastically reducing municipal carbon emissions.
                    </p>
                </article>

                <article id="intro-box-services" class="content-box intro-card">
                    <h3 class="box-title">Integrated Urban Services</h3>
                    <p class="box-text">
                        From automated stormwater flood monitoring to intelligent waste logistics and environmental air quality sensors, we equip councils with unified situational awareness.
                    </p>
                </article>
            </div>
        </section>

        <section id="platform-matrix-section" class="table-section">
            <header class="section-header">
                <h2 id="matrix-heading" class="section-title">Our Smart City Platforms &amp; Consultancy Tiers</h2>
                <p id="matrix-subheading" class="section-subtitle">Comprehensive digital solutions engineered for city councils, transit commissions, and utility providers</p>
            </header>

            <div class="table-responsive-wrapper">
                <table class="edtech-table">
                    <caption>Pacific Alliances Smart City Digital Solutions Architecture &amp; Service Tiers</caption>
                    <thead>
                        <tr>
                            <th scope="col">Platform Tier</th>
                            <th scope="col">Target Sector</th>
                            <th scope="col">Core Digital Modules</th>
                            <th scope="col">Urban Telemetry &amp; Environmental Analytics</th>
                            <th scope="col">Platform SLA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row" class="row-header">Smart Transit &amp; Mobility Hub</th>
                            <td>City Transit &amp; Roads Authorities</td>
                            <td>Dynamic signal priority, autonomous shuttle tracking, real-time passenger congestion mapping</td>
                            <td rowspan="2" class="merged-cell">Real-Time SCADA/IoT Sensor Ingestion, AI Predictive Dispatch, Environmental Carbon Footprint Tracking &amp; Anomaly Detection</td>
                            <td>99.9% Uptime</td>
                        </tr>
                        <tr>
                            <th scope="row" class="row-header">Renewable Energy &amp; Microgrid Manager</th>
                            <td>Energy Utilities &amp; Councils</td>
                            <td>Substation telemetry, automated load shedding, solar-battery storage balancing, emissions audit</td>
                            <td>99.95% Uptime</td>
                        </tr>
                        <tr>
                            <th scope="row" class="row-header">Municipal Urban Services Suite</th>
                            <td>Local Governments &amp; Shire Councils</td>
                            <td>IoT smart waste routing, drainage flood level sensors, public lighting controls, digital twin dashboard</td>
                            <td>Automated GIS mapping, acoustic leak detection, air quality index (AQI) alerts</td>
                            <td>99.99% Uptime</td>
                        </tr>
                        <tr>
                            <th scope="row" class="row-header" colspan="2">Universal Smart Infrastructure Standards</th>
                            <td colspan="3" class="merged-cell">Cyber-Physical Security (ISO 27001), High-Availability Distributed Edge Computing, Open City Data API Integration (Smart Cities Council Compliance)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="benefits-section" class="perks-section">
            <header class="section-header">
                <h2 id="benefits-heading" class="section-title">Why Join Our Smart City Consultancy?</h2>
                <p id="benefits-subheading" class="section-subtitle">Lead multi-million dollar infrastructure projects shaping tomorrow's connected societies</p>
            </header>

            <div id="perks-boxes-grid" class="boxes-grid-container">

                <div id="perk-box-compensation" class="content-box perk-item">
                    <div class="box-badge">01</div>
                    <h3 class="box-title">Elite Compensation</h3>
                    <p class="box-description">
                        Industry-leading consultancy remuneration, 13th-month bonus, project completion dividends, and premium corporate medical and dental health coverage.
                    </p>
                </div>

                <div id="perk-box-techstack" class="content-box perk-item">
                    <div class="box-badge">02</div>
                    <h3 class="box-title">Advanced Urban Tech Stack</h3>
                    <p class="box-description">
                        Work with high-throughput IoT time-series engines, React, TypeScript, Python data science pipelines, Docker, Kubernetes, and digital twin 3D modeling tools.
                    </p>
                </div>

                <div id="perk-box-flexibility" class="content-box perk-item">
                    <div class="box-badge">03</div>
                    <h3 class="box-title">Flexible &amp; Hybrid Working</h3>
                    <p class="box-description">
                        Enjoy flexible working arrangements combining modern urban campus facilities with work-from-home autonomy, 21 days annual leave, and wellness perks.
                    </p>
                </div>

                <div id="perk-box-learning" class="content-box perk-item">
                    <div class="box-badge">04</div>
                    <h3 class="box-title">Professional Certification Budget</h3>
                    <p class="box-description">
                        Annual AUD $3,500 dedicated budget for smart city international summits, AWS/Azure cloud architecture credentials, and urban planning certifications.
                    </p>
                </div>

                <div id="perk-box-culture" class="content-box perk-item">
                    <div class="box-badge">05</div>
                    <h3 class="box-title">Collaborative Multidisciplinary Team</h3>
                    <p class="box-description">
                        Join an inclusive, multinational advisory team uniting software developers, civil engineers, transport analysts, and environmental planners.
                    </p>
                </div>

                <div id="perk-box-impact" class="content-box perk-item">
                    <div class="box-badge">06</div>
                    <h3 class="box-title">Tangible Urban Impact</h3>
                    <p class="box-description">
                        Directly improve daily living conditions for millions of metropolitan residents by reducing traffic delays, safeguarding water grids, and accelerating net-zero goals.
                    </p>
                </div>

            </div>
        </section>

        <section id="featured-jobs-section" class="featured-jobs-container">
            <header class="section-header">
                <h2 id="featured-jobs-heading" class="section-title">Featured Infrastructure Openings</h2>
                <p id="featured-jobs-subheading" class="section-subtitle">We are actively recruiting passionate web developers, software architects, and data engineers</p>
            </header>

            <div id="jobs-preview-list" class="jobs-cards-grid">

                <article id="job-card-frontend" class="content-box job-preview-card">
                    <span class="job-tag full-time">Full-time</span>
                    <h3 class="job-role-title">Senior Full-Stack Engineer</h3>
                    <p class="job-department">Department: Smart Transit &amp; Urban Mobility</p>
                    <p class="job-location">Location: Melbourne</p>
                    <p class="job-brief">
                        Architect and deploy real-time transit telematics interfaces and microservices using React, Node.js, and high-performance WebSocket streams.
                    </p>
                    <a class="card-link" href="jobs.php#job-fs001">View Job Description &rarr;</a>
                </article>

                <article id="job-card-devops" class="content-box job-preview-card">
                    <span class="job-tag full-time">Full-time</span>
                    <h3 class="job-role-title">DevOps &amp; Cloud Architect</h3>
                    <p class="job-department">Department: Critical Infrastructure &amp; Security</p>
                    <p class="job-location">Location: Melbourne</p>
                    <p class="job-brief">
                        Engineer secure, fault-tolerant cloud infrastructures and automated CI/CD pipelines governing critical smart grid SCADA and urban services data.
                    </p>
                    <a class="card-link" href="jobs.php#job-do017">View Job Description &rarr;</a>
                </article>

                <article id="job-card-iot" class="content-box job-preview-card">
                    <span class="job-tag full-time">Full-time</span>
                    <h3 class="job-role-title">Smart City IoT &amp; Data Engineer</h3>
                    <p class="job-department">Department: Energy &amp; Environmental Analytics</p>
                    <p class="job-location">Location: Melbourne / Remote</p>
                    <p class="job-brief">
                        Develop streaming data pipelines for municipal sensor fleets, microgrid battery storage systems, and urban digital twin visualization dashboards.
                    </p>
                    <a class="card-link" href="jobs.php#job-dt023">View Job Description &rarr;</a>

                </article>

            </div>

            <div id="all-jobs-link-box" class="section-footer-action">
                <a id="btn-view-all-jobs" class="action-btn text-link-btn" href="jobs.php">View All Positions on Jobs Page &rarr;</a>
            </div>
        </section>

        <section id="process-section" class="recruitment-process-section">
            <header class="section-header">
                <h2 id="process-heading" class="section-title">Our 4-Step Consultancy Recruitment Process</h2>
                <p id="process-subheading" class="section-subtitle">Structured, transparent, and focused on collaborative problem-solving</p>
            </header>

            <div id="process-steps-container" class="process-steps-grid">
                
                <div id="step-box-1" class="content-box process-step-box">
                    <div class="step-number">Step 1</div>
                    <h3 class="step-title">Discover Opportunities</h3>
                    <p class="step-text">Explore our open positions on the <a href="jobs.php" class="inline-link">Jobs page</a> to find the urban consultancy role that aligns with your expertise.</p>
                </div>

                <div id="step-box-2" class="content-box process-step-box">
                    <div class="step-number">Step 2</div>
                    <h3 class="step-title">Apply Online</h3>
                    <p class="step-text">Submit your credentials and experience through our application form on the <a href="<?= $siteNavigation['apply']['href'] ?>" class="inline-link">Apply page</a>.</p>
                </div>

                <div id="step-box-3" class="content-box process-step-box">
                    <div class="step-number">Step 3</div>
                    <h3 class="step-title">Technical &amp; Advisory Dialogue</h3>
                    <p class="step-text">Meet with our principal infrastructure consultants and technical directors to discuss real-world municipal engineering challenges.</p>
                </div>

                <div id="step-box-4" class="content-box process-step-box">
                    <div class="step-number">Step 4</div>
                    <h3 class="step-title">Offer &amp; Induction</h3>
                    <p class="step-text">Receive your consultancy offer package, join the Pacific Alliances team, and begin deploying transformative smart city platforms.</p>
                </div>

            </div>
        </section>

        <section id="acknowledgement-section" class="acknowledgement-section" aria-labelledby="ack-heading">
            <div class="acknowledgement-card">
                <h2 id="ack-heading" class="acknowledgement-title">Acknowledgement of Country &amp; Indigenous Infrastructure Partnerships</h2>
                <p class="acknowledgement-text">
                    Pacific Alliances Smart City Consultancy respectfully acknowledges the Traditional Custodians of Country throughout Australia and pays our respects to Elders past, present, and emerging. We honor First Nations peoples as the world's oldest continuous engineers, navigators, and environmental custodians, who have cared for these lands, skies, and waterways for more than 65,000 years.
                </p>
                <p class="acknowledgement-text">
                    As an infrastructure consultancy partnering with municipal councils and industry leaders, we are dedicated to 'Designing with Country'. We actively collaborate with Traditional Owners to ensure modern urban planning, smart transit systems, and renewable microgrids respect sacred cultural heritage sites, restore native biodiversity, and embrace Indigenous ecological knowledge.
                </p>
                <p class="acknowledgement-text">
                    We passionately encourage applications from Aboriginal and Torres Strait Islander civil engineers, software developers, urban designers, and sustainability specialists to lead our smart city projects and shape equitable urban environments for future generations.
                </p>
            </div>
        </section>

        <section id="cta-section" class="cta-banner-section">
            <div id="cta-box-container" class="content-box cta-card-box">
                <h2 id="cta-heading" class="cta-title">Ready To Pioneer Smarter, Cleaner Cities?</h2>
                <p id="cta-desc" class="cta-text">
                    Your expertise can transform metropolitan infrastructure across the Asia-Pacific. Explore our open roles or apply today!
                </p>
                <div id="cta-buttons" class="cta-button-group">
                    <a id="cta-btn-jobs" class="action-btn primary-btn" href="jobs.php">Browse Job Roles</a>
                    <a id="cta-btn-apply" class="action-btn secondary-btn" href="<?= $siteNavigation['apply']['href'] ?>">Apply Directly</a>
                </div>
            </div>
        </section>

    </main>

    <?php require __DIR__ . '/common/footer.inc'; ?>

</body>
</html>
