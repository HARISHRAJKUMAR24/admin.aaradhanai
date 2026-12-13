<?php
function adInterconnectValidate(PDO $db, string $raw, int $self): array {
    if (strlen($raw) > 20000) throw new InvalidArgumentException('Inter-connect configuration too large.');
    $v = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($v)) throw new InvalidArgumentException('Invalid inter-connect configuration.');
    $out = [];
    foreach (['heading'=>150,'subheading'=>500] as $key=>$max) {
        $text = $v[$key] ?? '';
        if (!is_string($text) || mb_strlen($text)>$max) throw new InvalidArgumentException('Invalid inter-connect '.$key);
        $out[$key] = trim($text);
    }
    $ids = $v['domain_ids'] ?? [];
    if (!is_array($ids) || !array_is_list($ids) || count($ids)>100) throw new InvalidArgumentException('Select up to 100 domains.');
    foreach ($ids as $id) {
        if (!is_int($id) || $id<1 || $id===$self) throw new InvalidArgumentException('Invalid related domain.');
    }
    $ids = array_values(array_unique($ids));
    if ($ids) {
        $q = $db->prepare('SELECT id FROM astro_domains WHERE trash_status=0 AND id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
        $q->execute($ids);
        if (count($q->fetchAll(PDO::FETCH_COLUMN))!==count($ids)) throw new InvalidArgumentException('A selected domain is no longer available.');
    }
    $out['domain_ids']=$ids;
    return $out;
}
function adInterconnectSave(PDO $db, int $id, array $config): void {
    $json=json_encode($config, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $q=$db->prepare('INSERT INTO astro_domain_interconnect (domain_id, config_json) VALUES (?,?) ON DUPLICATE KEY UPDATE config_json=?');
    $q->execute([$id,$json,$json]);
}
