/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

import {NodeSelection} from "prosemirror-state";

/**
 * The Enter command of a plugin's keymap: on a selected node of the given type it opens its dialog (`editNode`). The
 * pencil of an image, a video or an audio file shows on hover only, the keyboard reaches the dialog this way (WCAG
 * 2.1.1); the arrow keys select the node. A plugin's keymap comes before the editor's, which would replace the node.
 */
export const editOnEnter = (typeName, editNode, context) => (state, dispatch, view) => {
    const {selection} = state;
    if (!(selection instanceof NodeSelection) || selection.node.type.name !== typeName) {
        return false;
    }

    if (dispatch) {
        editNode(selection.node, context, view);
    }
    return true;
};
