-- El barrio fiscal es texto libre; el esquema original lo limitaba a 2 caracteres.
ALTER TABLE fe_config MODIFY COLUMN barrio VARCHAR(100) NULL;
