/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

import {schema} from './schema';
import imsize_plugin from './markdownit_imsize';
import {getClassForFloat} from './imageFloat';
import {menu, editNode} from './menu';
import {imagePlugin} from "./plugin";
import {editOnEnter} from "../../util/editOnEnter";
import {validateHref} from "../../util/linkUtil";
import {filterFileUrl} from "../../humhub-bridge";

const image = {
    id: 'image',
    // Enter on the selected image opens its dialog, as its pencil on hover does
    keymap: (context) => ({'Enter': editOnEnter('image', editNode, context)}),
    schema: schema,
    // menu: (context) => menu(context),
    plugins: (context) => {
        return [
            imagePlugin(context)
        ];
    },
    registerMarkdownIt: (markdownIt) => {
        markdownIt.use(imsize_plugin);

        let defaultRender = markdownIt.renderer.rules.image || function (tokens, idx, options, env, self) {
            return self.renderToken(tokens, idx, options);
        };

        markdownIt.renderer.rules.image = (tokens, idx, options, env, self) => {
            let imageToken = tokens[idx];
            let srcIndex = imageToken.attrIndex('src');

            let srcFilter = filterFileUrl(imageToken.attrs[srcIndex][1]);
            imageToken.attrs[srcIndex][1] = validateHref(srcFilter.url) ? srcFilter.url : '#';

            if (srcFilter.guid) {
                imageToken.attrPush(['data-file-guid', srcFilter.guid]); // add new attribute

                // The media viewer shows the display version of the file, the original stays the download
                let displayFilter = filterFileUrl('file-guid:' + srcFilter.guid, 'display');
                if (displayFilter.url !== srcFilter.url && validateHref(displayFilter.url)) {
                    imageToken.attrPush(['data-ui-gallery-src', displayFilter.url]);
                }
            }

            if (env && env.context && env.context.uuid) {
                imageToken.attrPush(['data-ui-gallery', env.context.uuid]);
            }

            let float = imageToken.attrs[imageToken.attrIndex('float')][1];

            if (float) {
                imageToken.attrPush(['class', getClassForFloat(float)]);
                imageToken.attrs.splice(imageToken.attrIndex('float'), 1);
            }

            ['media-options', 'video', 'audio', 'controls', 'autoplay', 'muted', 'loop'].forEach((attr) => {
                const attrIndex = imageToken.attrIndex(attr);
                if (attrIndex >= 0) {
                    imageToken.attrs.splice(attrIndex, 1);
                }
            });

            // pass token to default renderer.
            return defaultRender(tokens, idx, options, env, self);
        };
    }
};

export default image;
