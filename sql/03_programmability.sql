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

-- [MEMBER 4: STORED PROCEDURE 2 - RESOLVE DISPUTE]

-- [MEMBER 5: VIEWS (3) & STORED PROCEDURE 3 - REVENUE REPORT]
