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

DELIMITER //

DROP FUNCTION IF EXISTS `fn_get_freelancer_completed_count` //
CREATE FUNCTION `fn_get_freelancer_completed_count`(p_freelancer_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_completed_count INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_completed_count
    FROM `PROJECT_ASSIGNMENT`
    WHERE `Freelancer_ID` = p_freelancer_id
      AND `Assignment_Status` = 'Completed';

    RETURN IFNULL(v_completed_count, 0);
END //

DROP FUNCTION IF EXISTS `fn_calculate_net_earnings` //
CREATE FUNCTION `fn_calculate_net_earnings`(p_freelancer_id INT)
RETURNS DECIMAL(10,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_net_earnings DECIMAL(10,2) DEFAULT 0.00;

    SELECT COALESCE(SUM(p.`Net_Freelancer_Amount`), 0.00)
    INTO v_net_earnings
    FROM `PAYMENT` p
    INNER JOIN `PROJECT_ASSIGNMENT` pa ON p.`Assignment_ID` = pa.`Assignment_ID`
    WHERE pa.`Freelancer_ID` = p_freelancer_id
      AND p.`Payment_Status` = 'Completed';

    RETURN v_net_earnings;
END //

DELIMITER ;

-- [MEMBER 3: STORED PROCEDURE 1 - ACCEPT PROPOSAL]

-- [MEMBER 4: STORED PROCEDURE 2 - RESOLVE DISPUTE]

-- [MEMBER 5: VIEWS (3) & STORED PROCEDURE 3 - REVENUE REPORT]
