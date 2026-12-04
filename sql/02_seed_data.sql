USE mintora_db;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE DISPUTE;
TRUNCATE TABLE REVIEW;
TRUNCATE TABLE PAYMENT;
TRUNCATE TABLE PROJECT_ASSIGNMENT;
TRUNCATE TABLE PROPOSAL;
TRUNCATE TABLE PROJECT_REQUIREMENT;
TRUNCATE TABLE PROJECT;
TRUNCATE TABLE AI_SERVICE;
TRUNCATE TABLE FREELANCER_SKILL;
TRUNCATE TABLE AI_SKILL;
TRUNCATE TABLE MANAGER;
TRUNCATE TABLE ADMIN_STAFF;
TRUNCATE TABLE CLIENT;
TRUNCATE TABLE FREELANCER;
TRUNCATE TABLE `USER`;
SET FOREIGN_KEY_CHECKS = 1;



INSERT INTO `USER`
    (`User_ID`, `Full_Name`, `Email`, `Password_Hash`, `Phone`, `User_Role`, `Account_Status`, `Created_At`)
VALUES
    (1,  'Kasun Perera',        'kasun.perera@example.lk',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 234 5678', 'Freelancer', 'Active',     '2025-01-08 09:15:00'),
    (2,  'Nadeesha Fernando',    'nadeesha.fernando@example.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 77 812 3456', 'Freelancer', 'Active',     '2025-01-11 10:30:00'),
    (3,  'Dhanushka Silva',     'dhanushka.silva@example.lk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 76 455 7821', 'Freelancer', 'Active',     '2025-01-14 14:20:00'),
    (4,  'Maya Patel',           'maya.patel@example.com',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+44 7700 900124', 'Freelancer', 'Active',     '2025-01-18 08:45:00'),
    (5,  'Amal Jayasinghe',     'amal.jayasinghe@example.lk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 903 4451', 'Freelancer', 'Active',     '2025-01-21 12:10:00'),
    (6,  'Ruwan Wickramasinghe','ruwan.wickramasinghe@example.lk','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 78 221 6390', 'Freelancer', 'Active',     '2025-01-24 16:05:00'),
    (7,  'Olivia Thompson',     'olivia.thompson@example.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1 415 555 0182', 'Freelancer', 'Active',     '2025-02-02 09:40:00'),
    (8,  'Tharindu Bandara',    'tharindu.bandara@example.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 75 660 1824', 'Freelancer', 'Active',     '2025-02-05 11:25:00'),
    (9,  'Sophie Martin',       'sophie.martin@example.fr',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+33 6 12 34 56 78','Freelancer','Active',     '2025-02-09 13:35:00'),
    (10, 'Chathuri Samarasinghe','chathuri.samarasinghe@example.lk','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 70 381 9927', 'Freelancer', 'Active',     '2025-02-12 15:50:00'),
    (11, 'Ethan Williams',      'ethan.williams@example.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+61 412 555 031', 'Freelancer', 'Active',     '2025-02-16 10:05:00'),
    (12, 'Pramod Gunawardena',  'pramod.gunawardena@example.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 72 144 2869', 'Freelancer', 'Suspended',  '2025-02-19 17:15:00'),

    (13, 'Anuradha Weerasinghe', 'anuradha.weerasinghe@example.lk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 510 3342', 'Client', 'Active', '2025-03-03 08:20:00'),
    (14, 'David Chen',           'david.chen@example.sg',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+65 8123 4567',   'Client', 'Active', '2025-03-06 09:25:00'),
    (15, 'Sanduni Rathnayake',   'sanduni.rathnayake@example.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 77 645 2198', 'Client', 'Active', '2025-03-10 11:40:00'),
    (16, 'Michael Brown',        'michael.brown@example.co.uk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+44 20 7946 0958','Client', 'Active', '2025-03-13 13:55:00'),
    (17, 'Harini Senanayake',    'harini.senanayake@example.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 76 118 7623', 'Client', 'Active', '2025-03-17 10:15:00'),
    (18, 'Emma Wilson',          'emma.wilson@example.com.au',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+61 3 5550 1276','Client', 'Active', '2025-03-20 14:45:00'),
    (19, 'Nuwan Rajapaksa',      'nuwan.rajapaksa@example.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 822 4509', 'Client', 'Active', '2025-03-24 09:35:00'),
    (20, 'Priya Nair',           'priya.nair@example.com',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+971 50 555 1048','Client', 'Active', '2025-03-28 16:20:00'),
    (21, 'Lukas Schneider',      'lukas.schneider@example.de',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+49 30 5557 2210','Client', 'Active', '2025-04-01 08:50:00'),
    (22, 'Chamodi Dias',         'chamodi.dias@example.lk',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 75 270 8831', 'Client', 'Active', '2025-04-05 12:05:00'),
    (23, 'James Anderson',       'james.anderson@example.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1 212 555 0146','Client', 'Active', '2025-04-08 15:25:00'),
    (24, 'Dilini Karunaratne',   'dilini.karunaratne@example.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 78 934 6172', 'Client', 'Pending','2025-04-12 10:35:00'),

    (25, 'Ishan Madushanka',     'ishan.madushanka@mintora.lk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 300 1001', 'Admin', 'Active', '2025-01-02 08:00:00'),
    (26, 'Malini Jayawardena',   'malini.jayawardena@mintora.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 77 300 1002', 'Admin', 'Active', '2025-01-03 08:00:00'),
    (27, 'Robert Green',         'robert.green@mintora.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+44 20 3000 1003','Admin', 'Active', '2025-01-04 08:00:00'),
    (28, 'Kavindi Dissanayake',  'kavindi.dissanayake@mintora.lk',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 76 300 1004', 'Admin', 'Active', '2025-01-05 08:00:00'),
    (29, 'Samuel Clark',         'samuel.clark@mintora.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1 617 555 1005','Admin', 'Active', '2025-01-06 08:00:00'),
    (30, 'Imesha Liyanage',      'imesha.liyanage@mintora.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 70 300 1006', 'Admin', 'Active', '2025-01-07 08:00:00'),
    (31, 'Grace Lee',            'grace.lee@mintora.sg',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+65 6300 1007',   'Admin', 'Active', '2025-01-08 08:00:00'),
    (32, 'Dinuka Amarasinghe',   'dinuka.amarasinghe@mintora.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 78 300 1008', 'Admin', 'Active', '2025-01-09 08:00:00'),
    (33, 'Laura Fischer',        'laura.fischer@mintora.de',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+49 30 3001 009','Admin', 'Active', '2025-01-10 08:00:00'),
    (34, 'Buddhika Kumara',      'buddhika.kumara@mintora.lk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 300 1010', 'Admin', 'Active', '2025-01-11 08:00:00'),

    (35, 'Chamath Ranasinghe',   'chamath.ranasinghe@mintora.lk',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 77 400 2001', 'Manager', 'Active', '2025-01-02 09:00:00'),
    (36, 'Meera Fernando',       'meera.fernando@mintora.lk',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 71 400 2002', 'Manager', 'Active', '2025-01-03 09:00:00'),
    (37, 'Aaron Mitchell',       'aaron.mitchell@mintora.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+61 2 4002 003','Manager', 'Active', '2025-01-04 09:00:00'),
    (38, 'Sachini Pathirana',    'sachini.pathirana@mintora.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 76 400 2004', 'Manager', 'Active', '2025-01-05 09:00:00'),
    (39, 'Daniel Evans',         'daniel.evans@mintora.co.uk',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+44 20 4002 005','Manager', 'Active', '2025-01-06 09:00:00'),
    (40, 'Nethmi Fonseka',       'nethmi.fonseka@mintora.lk',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 75 400 2006', 'Manager', 'Active', '2025-01-07 09:00:00'),
    (41, 'Marcus Tan',           'marcus.tan@mintora.sg',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+65 6400 2007',   'Manager', 'Active', '2025-01-08 09:00:00'),
    (42, 'Hiruni Abeysekera',    'hiruni.abeysekera@mintora.lk',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 70 400 2008', 'Manager', 'Active', '2025-01-09 09:00:00'),
    (43, 'Anna Mueller',         'anna.mueller@mintora.de',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+49 30 4002 009','Manager', 'Active', '2025-01-10 09:00:00'),
    (44, 'Nimesh Ekanayake',     'nimesh.ekanayake@mintora.lk',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+94 78 400 2010', 'Manager', 'Active', '2025-01-11 09:00:00');

INSERT INTO `FREELANCER`
    (`Freelancer_ID`, `Bio`, `Hourly_Rate`, `Experience_Years`, `Portfolio_URL`, `Avg_Rating`)
VALUES
    (1,  'Machine learning engineer specializing in forecasting, feature engineering, and production model deployment.', 68.00, 7, 'https://github.com/kasun-perera/ml-portfolio', 4.82),
    (2,  'NLP specialist building Sinhala-English language models, sentiment systems, and intelligent chatbots.', 75.00, 8, 'https://www.linkedin.com/in/nadeesha-fernando-nlp', 4.91),
    (3,  'Computer vision consultant with experience in medical imaging, defect detection, and edge inference.', 82.00, 6, 'https://dhanushka-silva.github.io/computer-vision', 4.76),
    (4,  'Deep learning researcher focused on transformers, recommendation engines, and multimodal AI systems.', 105.00, 9, 'https://github.com/maya-patel/deep-learning', 4.95),
    (5,  'Data analyst creating reliable dashboards, statistical models, and KPI automation for growing businesses.', 45.00, 4, 'https://amaljayasinghe.example.lk/portfolio', 4.63),
    (6,  'Generative AI developer delivering RAG applications, prompt pipelines, and custom LLM integrations.', 95.00, 5, 'https://github.com/ruwan-wickramasinghe/gen-ai', 4.88),
    (7,  'AI product engineer experienced in MLOps, model monitoring, and scalable cloud ML infrastructure.', 120.00,10, 'https://oliviathompson.example.com/portfolio', 4.93),
    (8,  'Logistics analytics specialist using predictive modeling and optimization for fleet operations.', 58.00, 5, 'https://tharindubandara.example.lk/analytics', 4.55),
    (9,  'Natural language processing engineer building document extraction and multilingual search solutions.', 88.00, 7, 'https://sophiemartin.example.fr/nlp-work', 4.84),
    (10, 'Healthcare data scientist developing explainable risk models and clinical reporting tools.', 72.00, 6, 'https://chathurisamarasinghe.example.lk/data-science', 4.79),
    (11, 'Computer vision engineer specializing in autonomous systems, OCR, and video analytics.', 110.00, 8, 'https://ethanwilliams.example.com/cv-portfolio', 4.90),
    (12, 'Entry-level generative AI developer building content workflows and exploratory language applications.', 25.00, 1, 'https://pramodgunawardena.example.lk/ai-work', 4.10);

INSERT INTO `CLIENT`
    (`Client_ID`, `Client_Type`, `Company_Name`, `Industry`, `Country`)
VALUES
    (13, 'Individual',     NULL,                          'EdTech',       'Sri Lanka'),
    (14, 'Organization',   'Harbour FinTech Singapore',    'FinTech',      'Singapore'),
    (15, 'Organization',   'Ceylon Care Health Network',   'Healthcare',   'Sri Lanka'),
    (16, 'Organization',   'Northstar Commerce UK',        'E-Commerce',   'UK'),
    (17, 'Individual',     NULL,                          'AgriTech',     'Sri Lanka'),
    (18, 'Organization',   'Pacific Logistics Australia',  'Logistics',    'Australia'),
    (19, 'Organization',   'PearlTeach Technologies',      'EdTech',       'Sri Lanka'),
    (20, 'Organization',   'Digital Naira Solutions',      'FinTech',      'USA'),
    (21, 'Organization',   'Rhein Data Systems',           'Data Analytics','Germany'),
    (22, 'Individual',     NULL,                          'Healthcare',   'Sri Lanka'),
    (23, 'Organization',   'Manhattan Health Analytics',   'Healthcare',   'USA'),
    (24, 'Organization',   'Green Harvest Lanka',          'AgriTech',     'Sri Lanka');

INSERT INTO `ADMIN_STAFF`
    (`Admin_ID`, `Department`, `Access_Level`)
VALUES
    (25, 'Platform Operations', 'SuperAdmin'),
    (26, 'Trust & Safety',      'Standard'),
    (27, 'Dispute Resolution',  'SuperAdmin'),
    (28, 'User Verification',   'Standard'),
    (29, 'Compliance',          'SuperAdmin'),
    (30, 'Trust & Safety',      'Standard'),
    (31, 'Platform Operations', 'Standard'),
    (32, 'Dispute Resolution',  'Standard'),
    (33, 'Compliance',          'Standard'),
    (34, 'User Verification',   'Standard');

INSERT INTO `MANAGER`
    (`Manager_ID`, `Division`, `Report_Scope`)
VALUES
    (35, 'Revenue & Finance',       'Oversees platform revenue, fee configuration, payout reconciliation, and financial reporting.'),
    (36, 'AI Marketplace Growth',   'Manages freelancer acquisition, service catalog growth, and marketplace campaign performance.'),
    (37, 'Enterprise Accounts',     'Handles strategic enterprise clients, account retention, and large AI project opportunities.'),
    (38, 'Quality Assurance',       'Monitors proposal quality, project delivery standards, and freelancer performance reviews.'),
    (39, 'Product Analytics',       'Reports on marketplace engagement, conversion metrics, and user behavior insights.'),
    (40, 'AI Marketplace Growth',   'Coordinates regional marketplace expansion and Sri Lankan specialist recruitment.'),
    (41, 'Enterprise Accounts',     'Supports international client onboarding and cross-border enterprise partnerships.'),
    (42, 'Revenue & Finance',       'Reviews transaction trends, platform fees, refunds, and monthly financial forecasts.'),
    (43, 'Product Analytics',       'Owns product KPI dashboards, experiment analysis, and research data quality.'),
    (44, 'Quality Assurance',       'Supervises service quality audits and dispute prevention across assigned divisions.');

-- [MEMBER 2: AI SKILLS, FREELANCER SKILLS, AND AI SERVICES]

INSERT INTO `AI_SKILL`
    (`Skill_ID`, `Skill_Name`, `AI_Category`, `Description`)
VALUES
    (1,  'Machine Learning Engineering', 'Machine Learning', 'Build, train, validate, and deploy supervised and unsupervised machine learning models.'),
    (2,  'Natural Language Processing', 'Natural Language Processing', 'Develop text classification, language understanding, and multilingual NLP applications.'),
    (3,  'Computer Vision', 'Computer Vision', 'Create image and video analysis systems for detection, segmentation, and recognition.'),
    (4,  'Deep Learning', 'Deep Learning', 'Design and optimize neural networks using modern deep learning frameworks.'),
    (5,  'Data Analytics', 'Data Analytics', 'Analyze datasets, create dashboards, and deliver clear business intelligence insights.'),
    (6,  'Generative AI Applications', 'Generative AI', 'Build RAG systems, prompt pipelines, and production applications powered by generative models.'),
    (7,  'MLOps and Model Operations', 'Machine Learning', 'Automate model training, deployment, monitoring, and lifecycle management.'),
    (8,  'Predictive Analytics', 'Data Analytics', 'Forecast trends and support operational decisions with statistical and predictive models.'),
    (9,  'Text Mining and Document Intelligence', 'Natural Language Processing', 'Extract structure and insights from unstructured documents and text collections.'),
    (10, 'Explainable AI for Healthcare', 'Data Analytics', 'Develop interpretable clinical models and transparent healthcare reporting solutions.'),
    (11, 'Robotics and Video Analytics', 'Computer Vision', 'Apply object tracking, OCR, and visual analytics to robotics and video systems.'),
    (12, 'AI Content Automation', 'Generative AI', 'Automate content generation, transformation, and review workflows with AI.');

INSERT INTO `FREELANCER_SKILL`
    (`Freelancer_ID`, `Skill_ID`, `Proficiency_Level`, `Years_Used`)
VALUES
    (1,  1,  'Expert',        7),
    (2,  2,  'Expert',        8),
    (3,  3,  'Advanced',      6),
    (4,  4,  'Expert',        9),
    (5,  5,  'Advanced',      4),
    (6,  6,  'Expert',        5),
    (7,  7,  'Expert',       10),
    (8,  8,  'Advanced',      5),
    (9,  9,  'Expert',        7),
    (10, 10, 'Advanced',      6),
    (11, 11, 'Expert',        8),
    (12, 12, 'Intermediate',  1),
    (1,  7,  'Advanced',      5),
    (2,  6,  'Advanced',      4),
    (3,  11, 'Advanced',      3);

INSERT INTO `AI_SERVICE`
    (`Freelancer_ID`, `Skill_ID`, `Service_Title`, `Description`, `Base_Price`, `Delivery_Days`, `Is_Active`)
VALUES
    (1,  1,  'Production Machine Learning Model', 'End-to-end training, validation, deployment, and monitoring for a business ML model.', 850.00, 14, 1),
    (2,  2,  'Bilingual NLP and Sentiment Solution', 'Build Sinhala-English sentiment analysis and language understanding workflows.', 920.00, 12, 1),
    (3,  3,  'Custom Computer Vision Inspection', 'Image classification and defect detection system with a deployable inference pipeline.', 980.00, 15, 1),
    (4,  4,  'Deep Learning Recommendation Engine', 'Train and integrate a neural recommendation system for products or content.', 1250.00, 18, 1),
    (5,  5,  'Interactive Business Data Dashboard', 'Clean, model, and visualize business metrics in an interactive executive dashboard.', 480.00, 7, 1),
    (6,  6,  'Enterprise RAG Application', 'Create a secure retrieval-augmented generation assistant from your documents.', 1100.00, 14, 1),
    (7,  7,  'MLOps Pipeline and Model Monitoring', 'Set up reproducible training, deployment, versioning, and model monitoring infrastructure.', 1450.00, 21, 1),
    (8,  8,  'Demand Forecasting and Optimization', 'Predict operational demand and optimize resources using historical datasets.', 650.00, 10, 1),
    (9,  9,  'Document Extraction and Search', 'Extract key fields and build multilingual search for business documents.', 780.00, 12, 1),
    (10, 10, 'Explainable Healthcare Risk Model', 'Develop an interpretable patient-risk model with reporting and validation outputs.', 1050.00, 16, 1),
    (11, 11, 'Video Analytics and OCR Platform', 'Detect objects, recognize text, and generate event insights from video streams.', 1320.00, 17, 1),
    (12, 12, 'AI Content Workflow Automation', 'Automate content drafting and review using configurable generative AI workflows.', 320.00, 5, 1);

INSERT INTO `PROJECT`
    (`Project_ID`, `Client_ID`, `Project_Title`, `Description`, `Budget_Amount`, `Deadline_Date`, `Project_Status`)
VALUES
    (1,  13, 'Adaptive Learning Recommendation Engine', 'Build a personalized course recommendation model using learner progress and assessment history.', 12500.00, '2027-02-15', 'Open'),
    (2,  14, 'Real-Time FinTech Fraud Detection', 'Develop a transaction risk scoring model with explainable alerts for the payments team.', 28000.00, '2027-03-31', 'Open'),
    (3,  15, 'Medical Imaging Triage Classifier', 'Create a validated image classification workflow to prioritize radiology cases for clinical review.', 32000.00, '2027-02-28', 'Open'),
    (4,  16, 'Retail Product Recommendation Platform', 'Prototype a recommendation service using customer interactions and product catalog data.', 18500.00, '2027-01-30', 'Open'),
    (5,  17, 'Smallholder Crop Yield Forecasting', 'Forecast seasonal yields from weather, soil, and historical harvest records for local farms.', 9200.00, '2027-03-15', 'Open'),
    (6,  18, 'Fleet Demand Forecasting and MLOps', 'Deploy a monitored demand forecasting pipeline to improve regional vehicle allocation.', 24000.00, '2027-04-15', 'Open'),
    (7,  19, 'Sinhala-English Tutoring Assistant', 'Analyze student questions and route them to relevant bilingual learning materials.', 14000.00, '2027-02-10', 'Open'),
    (8,  20, 'Financial Services Knowledge Assistant', 'Build a retrieval-augmented assistant grounded in approved customer support documents.', 22500.00, '2027-03-25', 'Open'),
    (9,  21, 'Enterprise Data Insights Dashboard', 'Deliver an analytics solution that highlights operational trends and performance indicators.', 16500.00, '2027-02-20', 'Open'),
    (10, 22, 'Explainable Patient Readmission Risk Model', 'Develop a clinically reviewable risk model using de-identified patient encounter data.', 19800.00, '2027-04-01', 'Open'),
    (11, 23, 'Clinical Records OCR and Object Detection', 'Extract key fields from scanned medical forms and identify regions requiring manual review.', 26500.00, '2027-04-30', 'Open'),
    (12, 24, 'Agriculture Content Generation Workflow', 'Create a controlled generative AI workflow for drafting localized farmer education materials.', 7800.00, '2027-01-31', 'Open');

INSERT INTO `PROJECT_REQUIREMENT`
    (`Project_ID`, `Skill_ID`, `Required_Level`, `Is_Mandatory`)
VALUES
    (1,  1,  'Advanced',      1),
    (1,  2,  'Intermediate',  1),
    (2,  1,  'Expert',        1),
    (3,  3,  'Advanced',      1),
    (3,  4,  'Advanced',      1),
    (4,  5,  'Advanced',      1),
    (5,  8,  'Intermediate',  1),
    (6,  7,  'Advanced',      1),
    (7,  2,  'Advanced',      1),
    (8,  6,  'Advanced',      1),
    (9,  5,  'Intermediate',  1),
    (9,  9,  'Intermediate',  0),
    (10, 10, 'Advanced',      1),
    (11, 11, 'Advanced',      1),
    (12, 12, 'Intermediate',  1);

INSERT INTO `PROPOSAL`
    (`Proposal_ID`, `Project_ID`, `Freelancer_ID`, `Bid_Amount`, `Estimated_Days`, `Cover_Letter`, `Proposal_Status`)
VALUES
    (1,  1,  1, 11200.00, 28, 'I can build a transparent recommendation baseline and validate it with your learner engagement data.', 'Pending'),
    (2,  1,  2, 11900.00, 32, 'I have experience personalizing bilingual learning journeys and can deliver a tested prototype.', 'Rejected'),
    (3,  2,  4, 26500.00, 55, 'I will develop a robust fraud scoring pipeline with model explanations and evaluation documentation.', 'Accepted'),
    (4,  2,  1, 25800.00, 52, 'My production forecasting and classification experience fits your transaction risk requirements.', 'Pending'),
    (5,  3,  3, 30500.00, 60, 'I can prepare an image classification workflow with careful validation and clinician-facing review outputs.', 'Pending'),
    (6,  3, 11, 31200.00, 58, 'I specialize in computer vision and will focus on reliable image triage and error analysis.', 'Rejected'),
    (7,  4,  5, 17200.00, 38, 'I will analyze catalog and customer behavior data to deliver a measurable recommendation prototype.', 'Accepted'),
    (8,  5,  8,  8700.00, 30, 'I can combine seasonal patterns and weather signals into a practical crop yield forecast.', 'Pending'),
    (9,  6,  7, 22800.00, 48, 'I will deploy a monitored forecasting service with reproducible training and operational alerts.', 'Accepted'),
    (10, 7,  2, 13200.00, 35, 'I can build and evaluate a Sinhala-English question understanding and content routing solution.', 'Pending'),
    (11, 8,  6, 21400.00, 42, 'I will implement a grounded retrieval-augmented assistant with source-aware responses.', 'Rejected'),
    (12, 9,  5, 15400.00, 34, 'I can turn your operational data into a clear dashboard and a documented set of business metrics.', 'Pending'),
    (13, 10, 10, 18700.00, 44, 'I will build an explainable risk model and prepare validation materials for clinical review.', 'Accepted'),
    (14, 11, 9, 25100.00, 50, 'I can combine document processing and computer vision to extract fields from scanned records.', 'Pending'),
    (15, 12, 12,  6900.00, 24, 'I will create a prompt workflow with review steps and localized agriculture content examples.', 'Rejected');

-- [ADMIN MODULE WAVE 1: ASSIGNMENTS, PAYMENTS, REVIEWS, AND DISPUTES]

INSERT INTO `PROJECT_ASSIGNMENT`
    (`Assignment_ID`, `Project_ID`, `Proposal_ID`, `Freelancer_ID`, `Agreed_Amount`, `Start_Date`, `Completion_Date`, `Assignment_Status`)
VALUES
    (1,  1,  1,  1, 11200.00, '2025-06-01', '2025-06-28', 'Completed'),
    (2,  2,  3,  4, 26500.00, '2025-06-05', '2025-07-30', 'Completed'),
    (3,  3,  5,  3, 30500.00, '2025-06-10', NULL,         'Disputed'),
    (4,  4,  7,  5, 17200.00, '2025-06-15', '2025-07-23', 'Completed'),
    (5,  5,  8,  8,  8700.00, '2025-06-20', '2025-07-20', 'Completed'),
    (6,  6,  9,  7, 22800.00, '2025-06-25', '2025-08-12', 'Completed'),
    (7,  7, 10,  2, 13200.00, '2025-07-01', NULL,         'Active'),
    (8,  9, 12,  5, 15400.00, '2025-07-05', NULL,         'Disputed'),
    (9, 10, 13, 10, 18700.00, '2025-07-10', '2025-08-23', 'Completed'),
    (10, 11, 14,  9, 25100.00, '2025-07-15', NULL,         'Active');

INSERT INTO `PAYMENT`
    (`Payment_ID`, `Assignment_ID`, `Amount_Paid`, `Platform_Fee`, `Net_Freelancer_Amount`, `Payment_Method`, `Payment_Status`, `Paid_At`)
VALUES
    (1,  1, 11200.00, 1120.00, 10080.00, 'Credit Card',    'Completed', '2025-06-29 10:00:00'),
    (2,  2, 26500.00, 2650.00, 23850.00, 'Bank Transfer',  'Completed', '2025-07-31 10:00:00'),
    (3,  3, 30500.00, 3050.00, 27450.00, 'Online Gateway', 'Pending',   '2025-08-01 10:00:00'),
    (4,  4, 17200.00, 1720.00, 15480.00, 'PayPal',         'Completed', '2025-07-24 10:00:00'),
    (5,  5,  8700.00,  870.00,  7830.00, 'Credit Card',    'Completed', '2025-07-21 10:00:00'),
    (6,  6, 22800.00, 2280.00, 20520.00, 'Bank Transfer',  'Completed', '2025-08-13 10:00:00'),
    (7,  7, 13200.00, 1320.00, 11880.00, 'Online Gateway', 'Refunded',  '2025-08-02 10:00:00'),
    (8,  8, 15400.00, 1540.00, 13860.00, 'PayPal',         'Completed', '2025-08-15 10:00:00'),
    (9,  9, 18700.00, 1870.00, 16830.00, 'Credit Card',    'Completed', '2025-08-24 10:00:00'),
    (10, 10, 25100.00, 2510.00, 22590.00, 'Bank Transfer', 'Pending',   '2025-08-01 10:00:00');

INSERT INTO `REVIEW`
    (`Review_ID`, `Assignment_ID`, `Reviewer_ID`, `Reviewee_ID`, `Rating`, `Comment`, `Reviewed_At`)
VALUES
    (1,  1, 13,  1, 5, 'Clear recommendations and a reliable learning model delivered on schedule.', '2025-06-30 09:00:00'),
    (2,  2, 14,  4, 5, 'Strong fraud detection results with useful explanations for the risk team.', '2025-08-01 09:00:00'),
    (3,  3, 15,  3, 4, 'Good technical progress; final acceptance is being handled through the dispute process.', '2025-08-02 09:00:00'),
    (4,  4, 16,  5, 4, 'The dashboard is clear and the supporting analysis is well documented.', '2025-07-25 09:00:00'),
    (5,  5, 17,  8, 5, 'Useful forecast with practical recommendations for the farming season.', '2025-07-22 09:00:00'),
    (6,  6, 18,  7, 5, 'Well monitored deployment and thorough operational handover.', '2025-08-14 09:00:00'),
    (7,  7, 19,  2, 4, 'The bilingual assistant is progressing well and communication has been prompt.', '2025-08-05 09:00:00'),
    (8,  8, 21,  5, 3, 'The dashboard needs revisions; the outstanding issues are under review.', '2025-08-16 09:00:00'),
    (9,  9, 22, 10, 5, 'The risk model is interpretable and the validation materials are comprehensive.', '2025-08-25 09:00:00'),
    (10, 10, 23,  9, 4, 'Good extraction quality and a helpful review workflow for the clinical team.', '2025-08-03 09:00:00');

INSERT INTO `DISPUTE`
    (`Dispute_ID`, `Assignment_ID`, `Raised_By_User_ID`, `Resolved_By_Admin_ID`, `Reason`, `Dispute_Status`, `Resolution_Notes`, `Created_At`)
VALUES
    (1,  1, 13, NULL, 'Request for clarification on the final model handover documentation.', 'Open',          NULL, '2025-07-01 08:00:00'),
    (2,  2, 14, NULL, 'Client requested a review of the final fraud alert thresholds.',       'Under Review',  NULL, '2025-08-02 08:00:00'),
    (3,  3, 15, NULL, 'Delivery acceptance and remaining imaging validation work are disputed.', 'Open',       NULL, '2025-08-03 08:00:00'),
    (4,  4, 16, 26,   'A dashboard revision was requested after the agreed delivery.',        'Resolved',      'The revision was completed and accepted by the client.', '2025-07-26 08:00:00'),
    (5,  5, 17, NULL, 'The client requested additional explanation of seasonal forecast inputs.', 'Under Review', NULL, '2025-07-23 08:00:00'),
    (6,  6, 18, NULL, 'The parties need admin assistance confirming the monitoring handover.', 'Open',        NULL, '2025-08-15 08:00:00'),
    (7,  7, 19, 25,   'A milestone payment timing concern was raised during active delivery.', 'Resolved',      'The milestone schedule was clarified and agreed by both parties.', '2025-08-06 08:00:00'),
    (8,  8, 21, NULL, 'The scope and delivery quality of the analytics dashboard are disputed.', 'Under Review', NULL, '2025-08-17 08:00:00'),
    (9,  9, 22, 27,   'The parties requested closure after the clinical review materials were accepted.', 'Closed', 'The parties confirmed the matter was settled.', '2025-08-26 08:00:00'),
    (10, 10, 23, NULL, 'The client requested a review of the OCR extraction error rate.',       'Open',          NULL, '2025-08-04 08:00:00');

-- [MEMBER 2: AI SKILLS, FREELANCER SKILLS, AND AI SERVICES]

INSERT INTO `AI_SKILL`
    (`Skill_ID`, `Skill_Name`, `AI_Category`, `Description`)
VALUES
    (1,  'Machine Learning Engineering', 'Machine Learning', 'Build, train, validate, and deploy supervised and unsupervised machine learning models.'),
    (2,  'Natural Language Processing', 'Natural Language Processing', 'Develop text classification, language understanding, and multilingual NLP applications.'),
    (3,  'Computer Vision', 'Computer Vision', 'Create image and video analysis systems for detection, segmentation, and recognition.'),
    (4,  'Deep Learning', 'Deep Learning', 'Design and optimize neural networks using modern deep learning frameworks.'),
    (5,  'Data Analytics', 'Data Analytics', 'Analyze datasets, create dashboards, and deliver clear business intelligence insights.'),
    (6,  'Generative AI Applications', 'Generative AI', 'Build RAG systems, prompt pipelines, and production applications powered by generative models.'),
    (7,  'MLOps and Model Operations', 'Machine Learning', 'Automate model training, deployment, monitoring, and lifecycle management.'),
    (8,  'Predictive Analytics', 'Data Analytics', 'Forecast trends and support operational decisions with statistical and predictive models.'),
    (9,  'Text Mining and Document Intelligence', 'Natural Language Processing', 'Extract structure and insights from unstructured documents and text collections.'),
    (10, 'Explainable AI for Healthcare', 'Data Analytics', 'Develop interpretable clinical models and transparent healthcare reporting solutions.'),
    (11, 'Robotics and Video Analytics', 'Computer Vision', 'Apply object tracking, OCR, and visual analytics to robotics and video systems.'),
    (12, 'AI Content Automation', 'Generative AI', 'Automate content generation, transformation, and review workflows with AI.');

INSERT INTO `FREELANCER_SKILL`
    (`Freelancer_ID`, `Skill_ID`, `Proficiency_Level`, `Years_Used`)
VALUES
    (1,  1,  'Expert',        7),
    (2,  2,  'Expert',        8),
    (3,  3,  'Advanced',      6),
    (4,  4,  'Expert',        9),
    (5,  5,  'Advanced',      4),
    (6,  6,  'Expert',        5),
    (7,  7,  'Expert',       10),
    (8,  8,  'Advanced',      5),
    (9,  9,  'Expert',        7),
    (10, 10, 'Advanced',      6),
    (11, 11, 'Expert',        8),
    (12, 12, 'Intermediate',  1),
    (1,  7,  'Advanced',      5),
    (2,  6,  'Advanced',      4),
    (3,  11, 'Advanced',      3);

INSERT INTO `AI_SERVICE`
    (`Freelancer_ID`, `Skill_ID`, `Service_Title`, `Description`, `Base_Price`, `Delivery_Days`, `Is_Active`)
VALUES
    (1,  1,  'Production Machine Learning Model', 'End-to-end training, validation, deployment, and monitoring for a business ML model.', 850.00, 14, 1),
    (2,  2,  'Bilingual NLP and Sentiment Solution', 'Build Sinhala-English sentiment analysis and language understanding workflows.', 920.00, 12, 1),
    (3,  3,  'Custom Computer Vision Inspection', 'Image classification and defect detection system with a deployable inference pipeline.', 980.00, 15, 1),
    (4,  4,  'Deep Learning Recommendation Engine', 'Train and integrate a neural recommendation system for products or content.', 1250.00, 18, 1),
    (5,  5,  'Interactive Business Data Dashboard', 'Clean, model, and visualize business metrics in an interactive executive dashboard.', 480.00, 7, 1),
    (6,  6,  'Enterprise RAG Application', 'Create a secure retrieval-augmented generation assistant from your documents.', 1100.00, 14, 1),
    (7,  7,  'MLOps Pipeline and Model Monitoring', 'Set up reproducible training, deployment, versioning, and model monitoring infrastructure.', 1450.00, 21, 1),
    (8,  8,  'Demand Forecasting and Optimization', 'Predict operational demand and optimize resources using historical datasets.', 650.00, 10, 1),
    (9,  9,  'Document Extraction and Search', 'Extract key fields and build multilingual search for business documents.', 780.00, 12, 1),
    (10, 10, 'Explainable Healthcare Risk Model', 'Develop an interpretable patient-risk model with reporting and validation outputs.', 1050.00, 16, 1),
    (11, 11, 'Video Analytics and OCR Platform', 'Detect objects, recognize text, and generate event insights from video streams.', 1320.00, 17, 1),
    (12, 12, 'AI Content Workflow Automation', 'Automate content drafting and review using configurable generative AI workflows.', 320.00, 5, 1);

