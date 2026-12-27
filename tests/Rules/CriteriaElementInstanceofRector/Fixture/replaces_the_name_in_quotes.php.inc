<?php

if (isset($criteria) && is_subclass_of($criteria, 'criteriaelement')) {
}
if (!\is_subclass_of($this->criteria, '\CriteriaElement') || is_a($criteria, 'CriteriaElement')) {
}

?>
-----
<?php

if (isset($criteria) && $criteria instanceof \CriteriaElement) {
}
if (!$this->criteria instanceof \CriteriaElement || $criteria instanceof \CriteriaElement) {
}

?>
