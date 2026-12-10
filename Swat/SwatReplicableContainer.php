<?php

/**
 * A container that replicates itself and its children.
 *
 * @copyright 2005-2016 silverorange
 * @license   http://www.gnu.org/copyleft/lesser.html LGPL License 2.1
 */
class SwatReplicableContainer extends SwatDisplayableContainer implements SwatReplicable
{
    /**
     * An array of unique id => title pairs, one for each replication.
     *
     * The ids are used to suffix the original widget ids to create unique
     * ids for the replicated widgets. Some sub-classes use the titles on
     * containers such as fieldsets which surround the replicated widgets.
     *
     * @var array
     *
     * @deprecated Use a SwatReplicableContainer::$replication_ids instead
     */
    public $replicators;

    /**
     * An array of unique ids, one for each replication.
     *
     * The ids are used to suffix the original widget ids to create unique
     * ids for the replicated widgets.
     *
     * @var array
     */
    public $replication_ids;

    private $widgets = [];
    private $prototype_widgets = [];

    /**
     * Creates a new replicator container.
     *
     * @param string $id a non-visible unique id for this widget
     *
     * @see SwatWidget::__construct()
     */
    public function __construct($id = null)
    {
        parent::__construct($id);
        $this->requires_id = true;
    }

    /**
     * Initilizes this replicable container.
     *
     * Goes through the internal widgets, clones them, and adds them to the
     * widget tree.
     */
    public function init()
    {
        // TODO: remove this when deprecated $replicators property is removed
        if ($this->replication_ids === null && $this->replicators !== null) {
            $this->replication_ids = array_keys($this->replicators);
        }

        if ($this->replication_ids === null) {
            $this->replication_ids = [0];
        }

        // Remove children, these are now the prototype widgets
        foreach ($this->children as $child_widget) {
            $this->prototype_widgets[] = $this->remove($child_widget);
        }

        foreach ($this->replication_ids as $id) {
            $this->addReplication($id);
        }

        parent::init();
    }

    public function addReplication($id)
    {
        if (!in_array($id, $this->replication_ids)) {
            $this->replication_ids[] = $id;
        }

        $suffix = '_' . $id;

        foreach ($this->prototype_widgets as $prototype_widget) {
            $widget = $prototype_widget->copy($suffix);

            if ($widget->id !== null) {
                $this->widgets[$id][$prototype_widget->id] = $widget;
            }

            if ($widget instanceof SwatUIParent) {
                foreach ($widget->getDescendants() as $descendant) {
                    if ($descendant->id !== null) {
                        $old_id = mb_substr(
                            $descendant->id,
                            0,
                            -mb_strlen($suffix),
                        );
                        $this->widgets[$id][$old_id] = $descendant;
                    }
                }
            }

            $this->add($widget);
        }
    }

    /**
     * Retrives a reference to a replicated widget.
     *
     * @template T of SwatWidget
     *
     * @param string          $widget_id     the unique id of the original widget
     * @param string          $replicator_id the replicator id of the replicated widget
     * @param class-string<T> $class         optional. The class the replicated
     *                                       widget is expected to be an
     *                                       instance of. This lets callers use
     *                                       properties and methods of the
     *                                       specific widget class.
     *
     * @return T|null a reference to the replicated widget, or null if the
     *                widget is not found
     *
     * @throws SwatInvalidClassException if the replicated widget is not an
     *                                   instance of <i>$class</i>
     */
    public function getWidget(
        $widget_id,
        $replicator_id,
        $class = SwatWidget::class,
    ) {
        $widget = null;

        if (isset($this->widgets[$replicator_id][$widget_id])) {
            $widget = $this->widgets[$replicator_id][$widget_id];
        }

        if ($widget !== null && !($widget instanceof $class)) {
            throw new SwatInvalidClassException(
                sprintf(
                    "Replicated widget '%s' is not an instance of %s.",
                    $widget_id,
                    $class,
                ),
                0,
                $widget,
            );
        }

        return $widget;
    }
}
