import React, { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Image,
  ScrollView,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { colors } from '../theme/colors';
import { api } from '../services/api';

const EMOJI_LIST = [
  '😀', '😂', '😍', '🔥', '🎉', '👍', '🙌', '😎',
  '❤️', '✨', '👏', '🚀', '💯', '😊', '🤔', '🥳',
  '💪', '🙏', '💡', '🌟', '🎯', '👌', '🤩', '☕',
  '🍕', '🏆', '🎵', '⚡', '🌈', '💬', '👀', '🤝'
];

export const CreatePostScreen = ({ navigation, route }: any) => {
  const [body, setBody] = useState('');
  const [selectedImage, setSelectedImage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [showEmojiPicker, setShowEmojiPicker] = useState(false);

  // Poll state
  const [showPoll, setShowPoll] = useState(false);
  const [pollQuestion, setPollQuestion] = useState('');
  const [pollOptions, setPollOptions] = useState(['', '']);

  const pickImage = async () => {
    const permissionResult = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permissionResult.granted) {
      Alert.alert('Permission Required', 'Permission to access gallery is required to pick an image.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      quality: 0.7,
      base64: true,
    });

    if (!result.canceled && result.assets && result.assets[0]) {
      const asset = result.assets[0];
      if (asset.base64) {
        const fullBase64 = asset.base64.startsWith('data:')
          ? asset.base64
          : `data:image/jpeg;base64,${asset.base64}`;
        setSelectedImage(fullBase64);
      } else {
        setSelectedImage(asset.uri);
      }
    }
  };

  const handleAddEmoji = (emoji: string) => {
    setBody(prev => prev + emoji);
  };

  const handleCreatePost = async () => {
    if (!body.trim() && !selectedImage) {
      Alert.alert('Empty Post', 'Please write something or attach a photo before posting.');
      return;
    }

    setIsSubmitting(true);
    try {
      const payload: any = {
        body: body.trim(),
      };

      if (selectedImage) {
        payload.image_base64 = selectedImage;
      }

      if (showPoll && pollQuestion.trim()) {
        const cleanOptions = pollOptions.map(o => o.trim()).filter(o => o.length > 0);
        if (cleanOptions.length >= 2) {
          payload.poll = {
            question: pollQuestion.trim(),
            options: cleanOptions,
          };
        }
      }

      const res = await api.post('/posts', payload);
      if (res.data?.success) {
        if (route.params?.onPostCreated) {
          route.params.onPostCreated();
        }
        navigation.goBack();
      } else {
        Alert.alert('Error', res.data?.message || 'Failed to publish post');
      }
    } catch (e: any) {
      Alert.alert('Error', e.response?.data?.message || e.message || 'Network error');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <TextInput
        style={styles.textInput}
        placeholder="What's happening? Use #hashtags and @mentions..."
        placeholderTextColor={colors.textLight}
        multiline
        value={body}
        onChangeText={setBody}
        maxLength={280}
        autoFocus
      />

      {/* Character Counter */}
      <View style={styles.counterRow}>
        <Text style={[styles.counterText, body.length > 250 && { color: colors.warning }]}>
          {body.length} / 280
        </Text>
      </View>

      {/* Selected Image Preview */}
      {selectedImage && (
        <View style={styles.imagePreviewContainer}>
          <Image source={{ uri: selectedImage }} style={styles.imagePreview} />
          <TouchableOpacity
            style={styles.removeImageBtn}
            onPress={() => setSelectedImage(null)}
          >
            <Ionicons name="close" size={18} color="#ffffff" />
          </TouchableOpacity>
        </View>
      )}

      {/* Poll Creation Box */}
      {showPoll && (
        <View style={styles.pollBox}>
          <View style={styles.pollHeader}>
            <Text style={styles.pollTitle}>Create an Interactive Poll</Text>
            <TouchableOpacity onPress={() => setShowPoll(false)}>
              <Ionicons name="close-circle" size={20} color={colors.textMuted} />
            </TouchableOpacity>
          </View>
          <TextInput
            style={styles.pollInput}
            placeholder="Ask a question..."
            placeholderTextColor={colors.textLight}
            value={pollQuestion}
            onChangeText={setPollQuestion}
          />
          {pollOptions.map((opt, idx) => (
            <TextInput
              key={idx}
              style={styles.pollOptionInput}
              placeholder={`Option ${idx + 1}`}
              placeholderTextColor={colors.textLight}
              value={opt}
              onChangeText={(txt) => {
                const next = [...pollOptions];
                next[idx] = txt;
                setPollOptions(next);
              }}
            />
          ))}
          {pollOptions.length < 4 && (
            <TouchableOpacity
              style={styles.addOptionBtn}
              onPress={() => setPollOptions([...pollOptions, ''])}
            >
              <Text style={styles.addOptionText}>+ Add another option</Text>
            </TouchableOpacity>
          )}
        </View>
      )}

      {/* Emoji Picker Popover */}
      {showEmojiPicker && (
        <View style={styles.emojiPickerContainer}>
          <View style={styles.emojiGrid}>
            {EMOJI_LIST.map((emoji, index) => (
              <TouchableOpacity
                key={index}
                style={styles.emojiBtn}
                onPress={() => handleAddEmoji(emoji)}
              >
                <Text style={styles.emojiText}>{emoji}</Text>
              </TouchableOpacity>
            ))}
          </View>
        </View>
      )}

      {/* Bottom Tool Bar */}
      <View style={styles.toolBar}>
        <TouchableOpacity style={styles.toolBtn} onPress={pickImage}>
          <Ionicons name="image-outline" size={22} color={colors.primary} />
          <Text style={styles.toolBtnText}>Photo</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={[styles.toolBtn, showEmojiPicker && styles.toolBtnActive]}
          onPress={() => setShowEmojiPicker(!showEmojiPicker)}
        >
          <Ionicons name="happy-outline" size={22} color="#f59e0b" />
          <Text style={styles.toolBtnText}>Emoji</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={[styles.toolBtn, showPoll && styles.toolBtnActive]}
          onPress={() => setShowPoll(!showPoll)}
        >
          <Ionicons name="bar-chart-outline" size={22} color={colors.secondary} />
          <Text style={styles.toolBtnText}>Poll</Text>
        </TouchableOpacity>
      </View>

      {/* Submit Button */}
      <TouchableOpacity
        style={[styles.submitBtn, isSubmitting && styles.submitBtnDisabled]}
        onPress={handleCreatePost}
        disabled={isSubmitting}
      >
        {isSubmitting ? (
          <ActivityIndicator color="#0f172a" />
        ) : (
          <>
            <Ionicons name="send" size={18} color="#0f172a" style={{ marginRight: 8 }} />
            <Text style={styles.submitBtnText}>Publish Post</Text>
          </>
        )}
      </TouchableOpacity>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  content: {
    padding: 20,
  },
  textInput: {
    minHeight: 130,
    color: colors.text,
    fontSize: 17,
    textAlignVertical: 'top',
    padding: 12,
    backgroundColor: colors.inputBackground,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  counterRow: {
    alignItems: 'flex-end',
    marginTop: 6,
    marginBottom: 10,
  },
  counterText: {
    color: colors.textLight,
    fontSize: 12,
  },
  imagePreviewContainer: {
    position: 'relative',
    marginVertical: 14,
    borderRadius: 12,
    overflow: 'hidden',
  },
  imagePreview: {
    width: '100%',
    height: 220,
    borderRadius: 12,
  },
  removeImageBtn: {
    position: 'absolute',
    top: 10,
    right: 10,
    backgroundColor: 'rgba(0,0,0,0.6)',
    borderRadius: 15,
    width: 30,
    height: 30,
    justifyContent: 'center',
    alignItems: 'center',
  },
  pollBox: {
    backgroundColor: colors.cardBackground,
    padding: 16,
    borderRadius: 12,
    marginVertical: 14,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  pollHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  pollTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  pollInput: {
    backgroundColor: colors.inputBackground,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    color: colors.text,
    padding: 10,
    fontSize: 14,
    marginBottom: 10,
  },
  pollOptionInput: {
    backgroundColor: colors.inputBackground,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    color: colors.text,
    padding: 10,
    fontSize: 14,
    marginBottom: 8,
  },
  addOptionBtn: {
    paddingVertical: 8,
    alignItems: 'center',
  },
  addOptionText: {
    color: colors.primary,
    fontSize: 14,
    fontWeight: '600',
  },
  emojiPickerContainer: {
    backgroundColor: colors.cardBackground,
    borderRadius: 12,
    padding: 12,
    marginVertical: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  emojiGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
  },
  emojiBtn: {
    width: '12%',
    paddingVertical: 8,
    alignItems: 'center',
    justifyContent: 'center',
  },
  emojiText: {
    fontSize: 22,
  },
  toolBar: {
    flexDirection: 'row',
    gap: 10,
    marginVertical: 14,
  },
  toolBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.cardBackground,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    gap: 8,
  },
  toolBtnActive: {
    borderColor: colors.primary,
    backgroundColor: 'rgba(56, 189, 248, 0.1)',
  },
  toolBtnText: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '600',
  },
  submitBtn: {
    flexDirection: 'row',
    backgroundColor: colors.primary,
    paddingVertical: 14,
    borderRadius: 10,
    justifyContent: 'center',
    alignItems: 'center',
    marginTop: 10,
  },
  submitBtnDisabled: {
    opacity: 0.6,
  },
  submitBtnText: {
    color: '#0f172a',
    fontSize: 16,
    fontWeight: '800',
  },
});
