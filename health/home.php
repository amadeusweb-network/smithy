<?php
contentBox(nodeValue(), cssUX::container . ' mt-3');
echo '<form method="get" action="./check/" target="spring_health" onsubmit="const action = $(event.submitter).data(\'action\'); if (action) this.action = action; return true;">' . NEWLINE;
$all = tagUX::checkbox('', '', true, ['onchange' => "$('.check-domain').prop('checked', $(this).prop('checked'));"]);
h2($all . getLink('All Domains', './'));

echo '<input type="submit" value="Check Health" data-action="./check/" />' . NEWLINE;
echo '<input type="submit" value="List Domains" data-action="./domains/" />' . NEWLINE;


colors::div('These domains are cached from www/whois/network/sites.tsv and rendered using datatables...', colors::warning, nodeValue());

function get_color($yes) { return $yes ? 'dark bg-success' : ''; }
function folderLink($folder, $root = false) {
	$name = $folder == 'all' ? 'All Folders' : humanize($folder);
	$domain = getQueryParameter('domain');
	$qs = '/?domain=' . $domain . '&folder=' . $folder;
	$checkable = !$root && $folder != 'all';
	$cb = tagUX::checkbox('folder[]', $domain . '--' . $folder, $checkable, $checkable ? ['class' => 'check-folder'] : ['disabled' => 'disabled']);
	return $cb . ($root ? '' : ' &mdash; ') . getLink('<u>' . $name . '</u>', pageUrl('health/' . $qs), get_color(getQueryParameter('folder') == $folder))
		;
}

if ($domainId = getQueryParameter('domain')) {
	echo CBCO;
	$item = domain::$known[$domainId];

	if ($folderId = getQueryParameter('folder')) {
		h2(humanize($folderId) . ' Sites');

		echo sitesHealth($item->getSites($folderId), $item);
		echo CBCO;

		h2(humanize($domainId) . ' Selected Folder(s)');
		echo folderLink($folderId, true) . BRNL;

		if ($item->subFolders) foreach ($item->subFolders as $folder) {
			if ($folderId != 'all' && $folderId != $folder) continue;
			$params = ['%subfol%' => $folder];
			$local = replaceItems($item->localBase, $params);
			$live = replaceItems($item->liveBase, $params);
			echo ' &mdash; ' . getLink($folder, '#') . ' &mdash;&gt; visit: ' . getLink($local, $local) . ' == ' . getLink($live, $live) . BRNL;
		}
		echo CBCO;
	}

	h2(humanize($domainId) . ' Domain', cssUX::m0);
	echo replaceItems('%1%%0%%checkbox% Folders:%0%%folders%', [BRNL, $item->heading,
		'checkbox' => tagUX::checkbox('', '', true, ['onchange' => "$('.check-folder').prop('checked', $(this).prop('checked'));"]),
		'folders' => folderLink('all') . BRNL . ($item->subFolders ? implode(BRNL, array_map(function ($fol) {  return folderLink($fol); }, $item->subFolders)) : 'no folders'),
	], WRAPREPLACE);
	echo CBCO;
}

if ($domainId) h2('This Domain', cssUX::m0);
$line = ($domainId ? '' : CBCO) . '%checkbox%%name%%nl%
mainSites:%nl%%sites%%nl%
';

foreach (domain::$known as $id => $item) {
	$item = domain::cast($item);
	if ($domainId && $domainId != $id) continue;

	if (is_local() && $domainId && $domainId == $id) {
		$generate = getQueryParameter('sites') == 'generate';
		echo getLink('Regenerate Sites PHP', pageUrl('health/?domain=' . $id .'&sites=generate'), buttons::buttonOutline($generate ? colors::success : colors::primary)) . BRNL;
		if ($generate) $item->saveEntry();
		echo BRNL;
	}

	echo replaceItems($line, [
		'nl' => BRNL,
		'checkbox' => tagUX::checkbox('domain[]', $id, !$domainId, ['class' => 'check-domain']),
		'name' => getLink($item->heading, pageUrl('health/?domain=' . $id), get_color($domainId == $id)),
		'sites' => sitesHealth($item->mainSites, $item),
	], WRAPREPLACE);
}

echo '</form>' . NEWLINE;
contentBox('end');
