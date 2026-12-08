-- Migrasi RBAC untuk modul laporan piutang - Fase 4D
-- Menambahkan otoritas group bisnis (pasar, rusunawa, sampah) ke modul lap-piutang-*
-- Konsisten dengan pola Fase 4B: group bisnis punya akses ke laporan miliknya

-- lap-piutang-pasar: group pasar + bpd
INSERT IGNORE INTO group_has_actions (group_id, module_id, action_id) VALUES
('pasar', 'lap-piutang-pasar', 'data_list'),
('pasar', 'lap-piutang-pasar', 'export_excel'),
('bpd', 'lap-piutang-pasar', 'data_list'),
('bpd', 'lap-piutang-pasar', 'export_excel');

-- lap-piutang-rusunawa: group rusunawa + bpd
INSERT IGNORE INTO group_has_actions (group_id, module_id, action_id) VALUES
('rusunawa', 'lap-piutang-rusunawa', 'data_list'),
('rusunawa', 'lap-piutang-rusunawa', 'export_excel'),
('bpd', 'lap-piutang-rusunawa', 'data_list'),
('bpd', 'lap-piutang-rusunawa', 'export_excel');

-- lap-piutang-sampah: group sampah + bpd
INSERT IGNORE INTO group_has_actions (group_id, module_id, action_id) VALUES
('sampah', 'lap-piutang-sampah', 'data_list'),
('sampah', 'lap-piutang-sampah', 'export_excel'),
('bpd', 'lap-piutang-sampah', 'data_list'),
('bpd', 'lap-piutang-sampah', 'export_excel');