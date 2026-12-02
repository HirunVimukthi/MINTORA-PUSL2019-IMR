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

-- [MEMBER 3: STORED PROCEDURE 1 - ACCEPT PROPOSAL]

DROP PROCEDURE IF EXISTS sp_accept_proposal_and_assign_project;

DELIMITER //

CREATE PROCEDURE sp_accept_proposal_and_assign_project(IN p_proposal_id INT)
BEGIN
    DECLARE v_project_id INT UNSIGNED DEFAULT NULL;
    DECLARE v_freelancer_id INT UNSIGNED DEFAULT NULL;
    DECLARE v_bid_amount DECIMAL(10,2) DEFAULT NULL;
    DECLARE v_proposal_not_found BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_proposal_not_found = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT Project_ID, Freelancer_ID, Bid_Amount
    INTO v_project_id, v_freelancer_id, v_bid_amount
    FROM PROPOSAL
    WHERE Proposal_ID = p_proposal_id
    FOR UPDATE;

    IF v_proposal_not_found THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Proposal not found';
    END IF;

    UPDATE PROPOSAL
    SET Proposal_Status = 'Accepted'
    WHERE Proposal_ID = p_proposal_id;

    UPDATE PROPOSAL
    SET Proposal_Status = 'Rejected'
    WHERE Project_ID = v_project_id
      AND Proposal_ID <> p_proposal_id
      AND Proposal_Status IN ('Pending', 'Accepted');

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
