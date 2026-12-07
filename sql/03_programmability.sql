USE mintora_db;

DROP TRIGGER IF EXISTS trg_calculate_payment_fee;
DROP TRIGGER IF EXISTS trg_update_freelancer_rating;

DELIMITER //

CREATE TRIGGER trg_calculate_payment_fee
BEFORE INSERT ON PAYMENT
FOR EACH ROW
BEGIN
    SET NEW.Platform_Fee = ROUND(NEW.Amount_Paid * 0.10, 2);
    SET NEW.Net_Freelancer_Amount = ROUND(NEW.Amount_Paid - NEW.Platform_Fee, 2);
END//

CREATE TRIGGER trg_update_freelancer_rating
AFTER INSERT ON REVIEW
FOR EACH ROW
BEGIN
    UPDATE FREELANCER
    SET Avg_Rating = COALESCE(
        (
            SELECT ROUND(AVG(Rating), 2)
            FROM REVIEW
            WHERE Reviewee_ID = NEW.Reviewee_ID
        ),
        0.00
    )
    WHERE Freelancer_ID = NEW.Reviewee_ID;
END//

DELIMITER ;

-- [MEMBER 2: USER-DEFINED FUNCTIONS (2 UDFs)]

DROP FUNCTION IF EXISTS fn_get_freelancer_completed_count;

DELIMITER //

CREATE FUNCTION fn_get_freelancer_completed_count(p_freelancer_id INT)
RETURNS INT
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE completed_count INT;

    SELECT COUNT(*)
    INTO completed_count
    FROM PROJECT_ASSIGNMENT
    WHERE Freelancer_ID = p_freelancer_id
      AND Assignment_Status = 'Completed';

    RETURN completed_count;
END//

DELIMITER ;

DROP FUNCTION IF EXISTS fn_calculate_net_earnings;

DELIMITER //

CREATE FUNCTION fn_calculate_net_earnings(p_freelancer_id INT)
RETURNS DECIMAL(10,2)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE net_earnings DECIMAL(10,2);

    SELECT COALESCE(SUM(p.Net_Freelancer_Amount), 0.00)
    INTO net_earnings
    FROM PAYMENT AS p
    INNER JOIN PROJECT_ASSIGNMENT AS a
        ON p.Assignment_ID = a.Assignment_ID
    WHERE a.Freelancer_ID = p_freelancer_id
      AND p.Payment_Status = 'Completed';

    RETURN net_earnings;
END//

DELIMITER ;

-- [MEMBER 3: STORED PROCEDURE 1 - ACCEPT PROPOSAL]

DROP PROCEDURE IF EXISTS sp_accept_proposal_and_assign_project;

DELIMITER //

CREATE PROCEDURE sp_accept_proposal_and_assign_project(IN p_proposal_id INT UNSIGNED)
BEGIN
    DECLARE v_project_id INT UNSIGNED DEFAULT NULL;
    DECLARE v_freelancer_id INT UNSIGNED DEFAULT NULL;
    DECLARE v_bid_amount DECIMAL(10,2) DEFAULT NULL;
    DECLARE v_proposal_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_project_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_record_not_found BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_record_not_found = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT Project_ID, Freelancer_ID, Bid_Amount, Proposal_Status
    INTO v_project_id, v_freelancer_id, v_bid_amount, v_proposal_status
    FROM PROPOSAL
    WHERE Proposal_ID = p_proposal_id
    FOR UPDATE;

    IF v_record_not_found THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Proposal not found';
    END IF;

    IF v_proposal_status <> 'Pending' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Proposal status is not Pending';
    END IF;

    SET v_record_not_found = FALSE;

    SELECT Project_Status
    INTO v_project_status
    FROM PROJECT
    WHERE Project_ID = v_project_id
    FOR UPDATE;

    IF v_record_not_found THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Parent project not found';
    END IF;

    IF v_project_status <> 'Open' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Project status is not Open';
    END IF;

    UPDATE PROPOSAL
    SET Proposal_Status = 'Accepted'
    WHERE Proposal_ID = p_proposal_id;

    UPDATE PROPOSAL
    SET Proposal_Status = 'Rejected'
    WHERE Project_ID = v_project_id
      AND Proposal_ID <> p_proposal_id
      AND Proposal_Status = 'Pending';

    UPDATE PROJECT
    SET Project_Status = 'In Progress'
    WHERE Project_ID = v_project_id;

    INSERT INTO PROJECT_ASSIGNMENT
        (Project_ID, Proposal_ID, Freelancer_ID, Agreed_Amount, Start_Date)
    VALUES
        (v_project_id, p_proposal_id, v_freelancer_id, v_bid_amount, CURRENT_DATE());

    COMMIT;
END//

DELIMITER ;

-- [MEMBER 4: STORED PROCEDURE 2 - RESOLVE DISPUTE]

-- [MEMBER 5: VIEWS (3) & STORED PROCEDURE 3 - REVENUE REPORT]

DROP PROCEDURE IF EXISTS sp_resolve_dispute_case;

DELIMITER //

CREATE PROCEDURE sp_resolve_dispute_case(
    IN p_dispute_id INT UNSIGNED,
    IN p_admin_id INT UNSIGNED,
    IN p_resolution_notes TEXT,
    IN p_dispute_status VARCHAR(20)
)
BEGIN
    DECLARE v_updated_rows INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF NOT EXISTS (
        SELECT 1
        FROM ADMIN_STAFF
        WHERE Admin_ID = p_admin_id
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Admin staff member not found';
    END IF;

    IF p_dispute_status IS NULL OR p_dispute_status NOT IN ('Resolved', 'Closed') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid final dispute status';
    END IF;

    UPDATE DISPUTE
    SET Dispute_Status = p_dispute_status,
        Resolved_By_Admin_ID = p_admin_id,
        Resolution_Notes = p_resolution_notes
    WHERE Dispute_ID = p_dispute_id
      AND Dispute_Status IN ('Open', 'Under Review');

    SET v_updated_rows = ROW_COUNT();

    IF v_updated_rows = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Dispute not found or is not awaiting resolution';
    END IF;

    COMMIT;
END//

DELIMITER ;

CREATE OR REPLACE VIEW vw_platform_revenue AS
SELECT
    DATE_FORMAT(Paid_At, '%Y-%m') AS Revenue_Month,
    YEAR(Paid_At) AS Revenue_Year,
    MONTH(Paid_At) AS Revenue_Month_Num,
    Payment_Method,
    COUNT(Payment_ID) AS Completed_Transactions,
    COALESCE(SUM(Amount_Paid), 0.00) AS Gross_Revenue,
    COALESCE(SUM(Platform_Fee), 0.00) AS Total_Platform_Fee,
    COALESCE(SUM(Net_Freelancer_Amount), 0.00) AS Total_Net_Payout
FROM PAYMENT
WHERE Payment_Status = 'Completed'
GROUP BY DATE_FORMAT(Paid_At, '%Y-%m'), YEAR(Paid_At), MONTH(Paid_At), Payment_Method
ORDER BY Revenue_Month DESC, Gross_Revenue DESC;

-- Top Freelancers View (Distinct completed projects & completed payouts)
CREATE OR REPLACE VIEW vw_top_freelancers AS
SELECT
    f.Freelancer_ID,
    u.Full_Name AS Freelancer_Name,
    u.Account_Status,
    COALESCE(f.Avg_Rating, 0.00) AS Avg_Rating,
    COUNT(DISTINCT CASE
        WHEN pa.Assignment_Status = 'Completed' THEN pa.Assignment_ID
    END) AS Completed_Projects,
    COALESCE(SUM(p.Net_Freelancer_Amount), 0.00) AS Total_Net_Earnings,
    RANK() OVER (
        ORDER BY
            COUNT(DISTINCT CASE WHEN pa.Assignment_Status = 'Completed' THEN pa.Assignment_ID END) DESC,
            COALESCE(SUM(p.Net_Freelancer_Amount), 0.00) DESC,
            COALESCE(f.Avg_Rating, 0.00) DESC
    ) AS Performance_Rank
FROM `USER` AS u
INNER JOIN FREELANCER AS f
    ON u.User_ID = f.Freelancer_ID
LEFT JOIN PROJECT_ASSIGNMENT AS pa
    ON f.Freelancer_ID = pa.Freelancer_ID
LEFT JOIN PAYMENT AS p
    ON pa.Assignment_ID = p.Assignment_ID
    AND p.Payment_Status = 'Completed'
WHERE u.User_Role = 'Freelancer'
GROUP BY f.Freelancer_ID, u.Full_Name, u.Account_Status, f.Avg_Rating
ORDER BY Completed_Projects DESC, Total_Net_Earnings DESC, Avg_Rating DESC, Freelancer_Name ASC;

-- AI Skill Category Demand View (Including zero-demand skills)
CREATE OR REPLACE VIEW vw_category_demand AS
SELECT
    s.Skill_ID,
    s.Skill_Name,
    s.AI_Category,
    COUNT(DISTINCT pr.Project_ID) AS Project_Demand,
    COALESCE(ROUND(AVG(p.Budget_Amount), 2), 0.00) AS Avg_Project_Budget,
    COALESCE(SUM(p.Budget_Amount), 0.00) AS Total_Project_Budget
FROM AI_SKILL AS s
LEFT JOIN PROJECT_REQUIREMENT AS pr
    ON s.Skill_ID = pr.Skill_ID
LEFT JOIN PROJECT AS p
    ON pr.Project_ID = p.Project_ID
GROUP BY s.Skill_ID, s.Skill_Name, s.AI_Category
ORDER BY Project_Demand DESC, Avg_Project_Budget DESC, s.Skill_Name ASC;

-- Stored Procedure 3 - Monthly Revenue Report (p_month = 0 for full year)
DROP PROCEDURE IF EXISTS sp_monthly_revenue_report;

DELIMITER //

CREATE PROCEDURE sp_monthly_revenue_report(
    IN p_year INT,
    IN p_month INT
)
BEGIN
    SELECT
        YEAR(Paid_At) AS Report_Year,
        MONTH(Paid_At) AS Report_Month,
        MONTHNAME(Paid_At) AS Month_Name,
        COUNT(Payment_ID) AS Transaction_Count,
        COALESCE(SUM(Amount_Paid), 0.00) AS Gross_Revenue,
        COALESCE(SUM(Platform_Fee), 0.00) AS Platform_Commission,
        COALESCE(SUM(Net_Freelancer_Amount), 0.00) AS Net_Freelancer_Payout
    FROM PAYMENT
    WHERE Payment_Status = 'Completed'
      AND YEAR(Paid_At) = p_year
      AND (p_month = 0 OR MONTH(Paid_At) = p_month)
    GROUP BY YEAR(Paid_At), MONTH(Paid_At), MONTHNAME(Paid_At)
    ORDER BY Report_Year ASC, Report_Month ASC;
END//

DELIMITER ;
