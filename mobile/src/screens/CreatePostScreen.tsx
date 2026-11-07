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

export const CreatePostScreen = ({ navigation, route }: any) => {
  const [body, setBody] = useState('');
  const [selectedImage, setSelectedImage] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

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
        placeholder="What's on your mind? Use #hashtags and @mentions..."
        placeholderTextColor={colors.textLight}
        multiline
        value={body}
        onChangeText={setBody}
        autoFocus
      />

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

      {/* Bottom Tool Bar */}
      <View style={styles.toolBar}>
        <TouchableOpacity style={styles.toolBtn} onPress={pickImage}>
          <Ionicons name="image-outline" size={24} color={colors.primary} />
          <Text style={styles.toolBtnText}>Photo</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.toolBtn}
          onPress={() => setShowPoll(!showPoll)}
        >
          <Ionicons name="bar-chart-outline" size={24} color={colors.secondary} />
          <Text style={styles.toolBtnText}>Poll</Text>
        </TouchableOpacity>
      </View>

      {/* Submit Button */}
      <TouchableOpacity
        style={[styles.publishBtn, isSubmitting && styles.btnDisabled]}
        onPress={handleCreatePost}
        disabled={isSubmitting}
      >
        {isSubmitting ? (
          <ActivityIndicator color="#0f172a" />
        ) : (
          <Text style={styles.publishBtnText}>Publish Post</Text>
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
    padding: 16,
  },
  textInput: {
    color: colors.text,
    fontSize: 18,
    minHeight: 140,
    textAlignVertical: 'top',
    marginBottom: 16,
  },
  imagePreviewContainer: {
    position: 'relative',
    marginBottom: 16,
  },
  imagePreview: {
    width: '100%',
    height: 220,
    borderRadius: 14,
    backgroundColor: '#0b1120',
  },
  removeImageBtn: {
    position: 'absolute',
    top: 10,
    right: 10,
    backgroundColor: 'rgba(0, 0, 0, 0.7)',
    borderRadius: 16,
    width: 32,
    height: 32,
    justifyContent: 'center',
    alignItems: 'center',
  },
  pollBox: {
    backgroundColor: colors.cardBackground,
    borderRadius: 14,
    padding: 14,
    marginBottom: 16,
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
    fontWeight: '700',
    fontSize: 15,
  },
  pollInput: {
    backgroundColor: colors.inputBg,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.inputBorder,
    paddingHorizontal: 12,
    paddingVertical: 10,
    color: colors.text,
    marginBottom: 8,
  },
  pollOptionInput: {
    backgroundColor: colors.inputBg,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.inputBorder,
    paddingHorizontal: 12,
    paddingVertical: 8,
    color: colors.text,
    marginBottom: 6,
    fontSize: 14,
  },
  addOptionBtn: {
    alignSelf: 'flex-start',
    marginTop: 4,
  },
  addOptionText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '600',
  },
  toolBar: {
    flexDirection: 'row',
    gap: 16,
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
    paddingTop: 16,
    marginBottom: 20,
  },
  toolBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: colors.cardBackground,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  toolBtnText: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '600',
  },
  publishBtn: {
    backgroundColor: colors.primary,
    borderRadius: 12,
    paddingVertical: 16,
    alignItems: 'center',
  },
  btnDisabled: {
    opacity: 0.6,
  },
  publishBtnText: {
    color: '#0f172a',
    fontSize: 16,
    fontWeight: '800',
  },
});
