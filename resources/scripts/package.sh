#!/bin/bash
upper_first ()
{
    printf "$1" | cut -c1 -z | tr -d '\0' | tr [:lower:] [:upper:]
    printf "$1" | cut -c2-
}

rootFolder="${PWD}";
sources="${PWD}"/code;
packageDir="${PWD}"/resources/packages;

rm -rf "${packageDir}"/*.zip;
mkdir -p "${PWD}"/tmp "${packageDir}";

namespaceRoot="${NAMESPACE_ROOT}";
components="${COMPONENTS}";
if [ "${components}" != "__UNDEFINED__" ]; then

  tmpDir="${PWD}"/tmp/comp;

  for component in $components
  do
    # create build directory
    mkdir -p "${tmpDir}"/administrator/components/com_"${component}" "${tmpDir}"/components/com_"${component}";

    # copy component to build directory
    cp -rf "${sources}"/"${namespaceRoot}"/Component/"$(upper_first "$component")"/Administrator/* "${tmpDir}"/administrator/components/com_"${component}";
    cp -rf "${sources}"/"${namespaceRoot}"/Component/"$(upper_first "$component")"/Site/* "${tmpDir}"/components/com_"${component}";
    # copy component media to build directory
    cp -rf "${sources}"/media/com_"${component}" "${tmpDir}"/media;
    # copy the component.xml
    cp -f "${tmpDir}"/administrator/components/com_"${component}"/"${component}".xml "${tmpDir}"/;
    # get the version for later use
    version=$(grep -Po '(?<=(<version>)).*(?=</version>)' "${tmpDir}"/"${component}".xml)
    # copy script.php
    cp -f "${tmpDir}"/administrator/components/com_"${component}"/script.php "${tmpDir}"/

    # make the zip
    cd "${tmpDir}" || exit;
    zip -r "${packageDir}"/com_"${component}"_"${version}".zip *;
    cp -f "${packageDir}"/com_"${component}"_"${version}".zip "${packageDir}"/com_"${component}".zip;

    #make a checksum
    checksum=$(sha512sum "${packageDir}"/com_"${component}"_"${version}".zip | awk '{print $1;}')
    echo "${checksum}"

    # set the new version and checksum in the update.xml
    sed -i -e "s/<version>\(.*\)<\/version>/<version>${version}<\/version>/" "${packageDir}"/com_"${component}"_update.xml
    sed -i -e "s/<sha512>\(.*\)<\/sha512>/<sha512>${checksum}<\/sha512>/" "${packageDir}"/com_"${component}"_update.xml
    downloadUrl="${DOWNLOAD_SERVER}"/com_"${component}"_"${version}".zip
    sed -i -e "s|\(<downloadurl type=\"full\" format=\"zip\">\)\(.*\)\(<\/downloadurl>\)|\1${downloadUrl}\3|" "${packageDir}"/com_"${component}"_update.xml

    cd "${rootFolder}" || exit;
    rm -rf "${tmpDir}"/administrator/components/com_"${component}";
    rm -rf "${tmpDir}"/components/com_"${component}";
    rm -f "${tmpDir}"/"${component}".xml;
  done
fi

templates="${SITE_TEMPLATES}";
if [ "${templates}" != "__UNDEFINED__" ]; then

  tmpDir="${PWD}"/tmp/tmpl

  for template in $templates
  do
    # create build directory
    mkdir -p "${tmpDir}"/"${template}";

    cp -rf "${sources}"/templates/${template}/* "${tmpDir}";
    cp -rf "${sources}"/media/templates/site/${template} ./temp/template/media

    # make the zip
    cd "${tmpDir}" || exit;
    zip -r "${packageDir}"/"${template}".zip *

    cd "${rootFolder}" || exit;

    rm -rf "${tmpDir:?}"/"${template}";
  done
fi

rm -rf "${PWD}"/tmp
