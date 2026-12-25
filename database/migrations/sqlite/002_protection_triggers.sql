-- Protection des données comptables, directement dans la base.
-- Même si quelqu'un contourne l'application (accès direct à la base, bug...),
-- les ventes, factures et le journal d'audit ne peuvent être ni effacés ni falsifiés.

CREATE TRIGGER sales_no_delete BEFORE DELETE ON sales
BEGIN
    SELECT RAISE(ABORT, 'Interdit : une vente ne peut pas être supprimée, seulement annulée.');
END;
-- @@
-- Seule modification autorisée sur une vente : passer de « validée » à « annulée ».
CREATE TRIGGER sales_only_void BEFORE UPDATE ON sales
WHEN OLD.status <> 'completed'
  OR NEW.status <> 'voided'
  OR NEW.number <> OLD.number
  OR NEW.total_cents <> OLD.total_cents
  OR NEW.created_at <> OLD.created_at
  OR NEW.payment_method <> OLD.payment_method
  OR NEW.amount_tendered_cents <> OLD.amount_tendered_cents
  OR NEW.cashier_id <> OLD.cashier_id
  OR COALESCE(NEW.customer_id, 0) <> COALESCE(OLD.customer_id, 0)
  OR NEW.discount_percent <> OLD.discount_percent
  OR NEW.discount_cents <> OLD.discount_cents
BEGIN
    SELECT RAISE(ABORT, 'Interdit : une vente ne peut pas être modifiée.');
END;
-- @@
CREATE TRIGGER sale_lines_readonly_update BEFORE UPDATE ON sale_lines
BEGIN
    SELECT RAISE(ABORT, 'Interdit : les lignes de ticket sont en lecture seule.');
END;
-- @@
CREATE TRIGGER sale_lines_readonly_delete BEFORE DELETE ON sale_lines
BEGIN
    SELECT RAISE(ABORT, 'Interdit : les lignes de ticket sont en lecture seule.');
END;
-- @@
CREATE TRIGGER invoices_readonly_update BEFORE UPDATE ON invoices
BEGIN
    SELECT RAISE(ABORT, 'Interdit : une facture émise ne peut pas être modifiée.');
END;
-- @@
CREATE TRIGGER invoices_readonly_delete BEFORE DELETE ON invoices
BEGIN
    SELECT RAISE(ABORT, 'Interdit : une facture émise ne peut pas être supprimée.');
END;
-- @@
CREATE TRIGGER audit_readonly_update BEFORE UPDATE ON audit_log
BEGIN
    SELECT RAISE(ABORT, 'Interdit : le journal d''audit est en ajout seulement.');
END;
-- @@
CREATE TRIGGER audit_readonly_delete BEFORE DELETE ON audit_log
BEGIN
    SELECT RAISE(ABORT, 'Interdit : le journal d''audit est en ajout seulement.');
END;
