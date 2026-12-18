.PHONY: install

INSTALL_DIR ?= $(HOME)/.local/bin

install:
	mkdir -p "$(INSTALL_DIR)"
	ln -sfn "$(CURDIR)/champ.php" "$(INSTALL_DIR)/champ"
