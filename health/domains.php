<?php

$filter = (new healthFilters())->showInput();

$items = [];

foreach (domain::$known as $id => $item) {
	$item = domain::cast($item);
	if ($filter->skipDomain($id)) continue;

	$site = site::getInfo($item->folder . 'www', $item);
	if ($site)
		$items[] = appendSite($site, $item);
	else if (is_local())
		showDebugging('www missing', $item->folder . 'www');

	if ($item->subFolders) foreach ($item->subFolders as $fol) {
		if ($filter->skipFolder($fol)) continue;
		foreach ($item->getSites($fol) as $site)
			$items[] = appendSite($site, $item, $fol);
	}
}

features::ensureTables();
tableBuilder::factory(getPageParameterAt(), $items, FILTERTABLE);

function appendSite(site $site, domain $domain, $folder = '') {
	$array = (array)$site;
	unset($array['siteName']);
	unset($array['expectedLocalUrl']);
	$in = $domain->heading;
	if ($folder) $in .= ' (' . $folder . ')';
	$img = '<img src="'.$site->assetUrl . $site->key .'-logo.png" class="img-fluid img-max-200" />';
	$name = getLink($site->siteName . HRTAG . $img, $site->getUrl());
	return array_merge(['site' => $name, 'domain' => $in], $array);
}
