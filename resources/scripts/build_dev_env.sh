# Update the package lists.
apt update
#apt install make
apt install docker.io
apt install zip
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/master/install.sh | bash
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && \. "$NVM_DIR/nvm.sh"  # This loads nvm
[ -s "$NVM_DIR/bash_completion" ] && \. "$NVM_DIR/bash_completion"  # This loads nvm bash_completion
npm config set allow-scripts=@parcel/watcher --location=user
npm install -g sass
# Install PHP.
apt install -y php
usermod -aG docker $USER
newgrp docker
touch ${PWD}/resources/config/.dev_env_build

#make start
