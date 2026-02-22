USE farmers_dashboard;

ALTER TABLE farmers 
ADD COLUMN currency VARCHAR(10) DEFAULT 'USD',
ADD COLUMN measurement_units VARCHAR(20) DEFAULT 'imperial',
ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 8.5,
ADD COLUMN low_stock_alerts BOOLEAN DEFAULT TRUE,
ADD COLUMN new_order_alerts BOOLEAN DEFAULT TRUE,
ADD COLUMN weekly_reports BOOLEAN DEFAULT FALSE;