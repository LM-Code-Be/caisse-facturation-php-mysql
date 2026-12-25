-- Protection des données comptables, directement dans la base (MySQL).
-- Les ventes, factures et le journal d'audit ne peuvent être ni effacés ni falsifiés.

CREATE TRIGGER sales_no_delete BEFORE DELETE ON sales FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : une vente ne peut pas etre supprimee, seulement annulee.';
-- @@
CREATE TRIGGER sales_only_void BEFORE UPDATE ON sales FOR EACH ROW
BEGIN
    IF OLD.status <> 'completed'
       OR NEW.status <> 'voided'
       OR NEW.number <> OLD.number
       OR NEW.total_cents <> OLD.total_cents
       OR NEW.created_at <> OLD.created_at
       OR NEW.payment_method <> OLD.payment_method
       OR NEW.amount_tendered_cents <> OLD.amount_tendered_cents
       OR NEW.cashier_id <> OLD.cashier_id
       OR COALESCE(NEW.customer_id, 0) <> COALESCE(OLD.customer_id, 0)
       OR NEW.discount_percent <> OLD.discount_percent
       OR NEW.discount_cents <> OLD.discount_cents THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : une vente ne peut pas etre modifiee.';
    END IF;
END;
-- @@
CREATE TRIGGER sale_lines_readonly_update BEFORE UPDATE ON sale_lines FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : les lignes de ticket sont en lecture seule.';
-- @@
CREATE TRIGGER sale_lines_readonly_delete BEFORE DELETE ON sale_lines FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : les lignes de ticket sont en lecture seule.';
-- @@
CREATE TRIGGER invoices_readonly_update BEFORE UPDATE ON invoices FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : une facture emise ne peut pas etre modifiee.';
-- @@
CREATE TRIGGER invoices_readonly_delete BEFORE DELETE ON invoices FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : une facture emise ne peut pas etre supprimee.';
-- @@
CREATE TRIGGER audit_readonly_update BEFORE UPDATE ON audit_log FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : le journal d audit est en ajout seulement.';
-- @@
CREATE TRIGGER audit_readonly_delete BEFORE DELETE ON audit_log FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interdit : le journal d audit est en ajout seulement.';
