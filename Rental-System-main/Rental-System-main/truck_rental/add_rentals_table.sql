-- Add RENTALS table (run without resetting existing data)
BEGIN EXECUTE IMMEDIATE 'DROP TABLE rentals'; EXCEPTION WHEN OTHERS THEN NULL; END;
/

CREATE TABLE rentals (
    rental_id       NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    asset_id        NUMBER NOT NULL,
    customer_id     NUMBER NOT NULL,
    renter_name     VARCHAR2(150) NOT NULL,
    renter_address  VARCHAR2(200) NOT NULL,
    renter_contact  VARCHAR2(20) NOT NULL,
    payment_mode    VARCHAR2(20) NOT NULL,
    rental_date     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rental_asset FOREIGN KEY (asset_id) REFERENCES assets(asset_id),
    CONSTRAINT fk_rental_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
);

COMMIT;

SELECT 'RENTALS TABLE CREATED!' AS status FROM dual;
SELECT table_name FROM user_tables WHERE table_name = 'RENTALS';

EXIT;
