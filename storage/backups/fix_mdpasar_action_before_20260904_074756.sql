INSERT INTO actions (module_id,action_id,option,action,description,log) VALUES ('md-pasar','delete_list','delete','list','Hapus data master data pasar','1');
INSERT INTO group_has_actions (id,group_id,module_id,action_id) VALUES ('59826','pasar','md-pasar','delete_list');
INSERT INTO group_has_actions (id,group_id,module_id,action_id) VALUES ('61054','admin','md-pasar','delete_list');
INSERT INTO group_has_actions (id,group_id,module_id,action_id) VALUES ('61060','superadmin','md-pasar','delete_list');
